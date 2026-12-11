<?php

namespace App\Services;

use App\Models\ComplaintCategory;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketFeedback;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TicketWorkflowService
{
    public function __construct(
        protected TicketNumberService $ticketNumberService,
        protected SlaManagementService $slaService,
        protected NotificationService $notificationService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Create a new complaint ticket.
     */
    public function createTicket(array $data, User $complainant): Ticket
    {
        return DB::transaction(function () use ($data, $complainant) {
            $trackingId = $this->ticketNumberService->generateTrackingId();

            $priority = $data['priority'] ?? null;
            if (empty($priority) && ! empty($data['category_id'])) {
                $category = ComplaintCategory::find($data['category_id']);
                $priority = $category?->default_priority ?? 'medium';
            }

            $ticket = new Ticket;
            $ticket->tracking_id = $trackingId;
            $ticket->complainant_id = $complainant->id;
            $ticket->department_id = $data['department_id'] ?? $complainant->department_id;
            $ticket->category_id = $data['category_id'];
            $ticket->subcategory_id = $data['subcategory_id'] ?? null;
            $ticket->asset_id = $data['asset_id'] ?? null;
            $ticket->title = $data['title'];
            $ticket->description = $data['description'];
            $ticket->priority = $priority ?: 'medium';
            $ticket->status = 'submitted';
            $ticket->location = $data['location'] ?? null;
            $ticket->room_number = $data['room_number'] ?? null;
            $ticket->asset_tag_or_serial = $data['asset_tag_or_serial'] ?? null;
            $ticket->contact_number = $data['contact_number'] ?? $complainant->phone;
            $ticket->affected_users_count = $data['affected_users_count'] ?? 1;
            $ticket->impact_level = $data['impact_level'] ?? 'Individual';
            $ticket->preferred_visit_time = $data['preferred_visit_time'] ?? null;
            $ticket->additional_info = $data['additional_info'] ?? null;
            $ticket->submitted_at = now();

            // Set initial SLA targets
            $this->slaService->setInitialDeadlines($ticket);
            $ticket->save();

            // Persist uploaded supporting documents (max 2MB each)
            if (! empty($data['attachment_files']) && is_array($data['attachment_files'])) {
                $disk = Storage::disk('public');
                foreach ($data['attachment_files'] as $filePath) {
                    if (! is_string($filePath) || $filePath === '') {
                        continue;
                    }
                    TicketAttachment::create([
                        'ticket_id' => $ticket->id,
                        'uploaded_by_user_id' => $complainant->id,
                        'file_name' => basename($filePath),
                        'file_path' => $filePath,
                        'file_size' => $disk->exists($filePath) ? $disk->size($filePath) : 0,
                        'file_type' => $disk->exists($filePath) ? ($disk->mimeType($filePath) ?: null) : null,
                        'is_internal' => false,
                    ]);
                }
            }

            // Record status timeline
            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $complainant->id,
                'from_status' => null,
                'to_status' => 'submitted',
                'action_label' => 'Complaint Submitted',
                'comment' => 'Complaint lodged by '.$complainant->name,
                'is_visible_to_complainant' => true,
            ]);

            // Audit log
            $this->auditLogService->log(
                action: 'created_complaint',
                auditable: $ticket,
                description: "New ticket {$trackingId} submitted by {$complainant->name}"
            );

            // Notifications
            $this->notificationService->notifyComplainant(
                $ticket,
                'submitted',
                'Complaint Submitted Successfully',
                "Your complaint {$trackingId} has been submitted. Our IT Hardware and Networking team will review it shortly."
            );

            $this->notificationService->notifyItLeadership(
                $ticket,
                'submitted',
                'New IT Complaint Submitted',
                "New complaint {$trackingId} submitted by {$complainant->name} ({$ticket->department?->name}): {$ticket->title}"
            );

            return $ticket;
        });
    }

    /**
     * Assign one or multiple technicians to a ticket.
     *
     * @param  array<int>  $technicianIds
     */
    public function assignTechnicians(Ticket $ticket, array $technicianIds, User $assigner, ?string $notes = null, ?string $priority = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $technicianIds, $assigner, $notes, $priority) {
            $technicianIds = array_values(array_filter(array_unique(array_map('intval', $technicianIds))));
            if (empty($technicianIds)) {
                throw new \InvalidArgumentException('At least one technician must be selected.');
            }

            $technicians = User::whereIn('id', $technicianIds)->where('is_active', true)->get();
            if ($technicians->isEmpty()) {
                throw new \InvalidArgumentException('No valid active technicians found.');
            }

            $fromStatus = $ticket->status;
            $newStatus = in_array($ticket->status, ['on_hold'], true) ? $ticket->status : 'in_progress';

            $oldPriority = $ticket->priority;
            if ($priority && in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
                $ticket->priority = $priority;
            }

            $ticket->assigned_technician_id = $technicians->first()->id;
            $ticket->assigned_at = now();
            $ticket->work_started_at = $ticket->work_started_at ?? now();
            $ticket->status = $newStatus;

            // Recalculate SLA targets if priority changed
            if ($ticket->wasChanged('priority')) {
                $this->slaService->setInitialDeadlines($ticket);
            }

            // Fulfill SLA response
            $this->slaService->markResponseFulfilled($ticket);
            $ticket->save();

            // Deactivate any assignments that were removed from the selection
            $currentAssignments = TicketAssignment::where('ticket_id', $ticket->id)
                ->where('is_active', true)
                ->get();

            $existingUserIds = [];
            foreach ($currentAssignments as $assignment) {
                if (! in_array($assignment->assigned_to_user_id, $technicianIds, true)) {
                    $assignment->is_active = false;
                    $assignment->save();
                } else {
                    $existingUserIds[] = $assignment->assigned_to_user_id;
                    if ($notes) {
                        $assignment->notes = $notes;
                        $assignment->save();
                    }
                }
            }

            $newlyAssignedTechs = collect();
            foreach ($technicians as $tech) {
                if (! in_array($tech->id, $existingUserIds, true)) {
                    TicketAssignment::create([
                        'ticket_id' => $ticket->id,
                        'assigned_to_user_id' => $tech->id,
                        'assigned_by_user_id' => $assigner->id,
                        'status' => 'in_progress',
                        'notes' => $notes,
                        'started_at' => now(),
                        'assigned_at' => now(),
                        'is_active' => true,
                    ]);
                    $newlyAssignedTechs->push($tech);
                }
            }

            $techNames = $technicians->pluck('name')->join(', ');
            $historyComment = "Assigned to {$techNames} by {$assigner->name}. Status automatically moved to In Progress.";

            if ($priority && $priority !== $oldPriority) {
                $historyComment .= ' Priority adjusted to '.ucfirst($priority).'.';
            }

            if ($notes) {
                $historyComment .= " Note: {$notes}";
            }

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $assigner->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'action_label' => 'Technicians Assigned & In Progress',
                'comment' => $historyComment,
                'is_visible_to_complainant' => true,
            ]);

            // Audit log
            $this->auditLogService->log(
                action: 'assigned_technicians',
                auditable: $ticket,
                description: "Ticket {$ticket->tracking_id} assigned to [{$techNames}] by {$assigner->name}"
            );

            // Notifications
            $this->notificationService->notifyComplainant(
                $ticket,
                'assigned',
                'Technician(s) Assigned',
                "Your complaint {$ticket->tracking_id} has been assigned to {$techNames}. You will receive further updates as work progresses."
            );

            foreach ($newlyAssignedTechs as $tech) {
                $this->notificationService->sendNotification(
                    collect([$tech]),
                    $ticket,
                    'assigned',
                    'Ticket Assigned To You',
                    "You have been assigned complaint {$ticket->tracking_id}: {$ticket->title}. Assigned by {$assigner->name}."
                );
            }

            return $ticket;
        });
    }

    /**
     * Assign or reassign a single technician (wrapper).
     */
    public function assignTechnician(Ticket $ticket, User $technician, User $assigner, ?string $notes = null, ?string $priority = null): Ticket
    {
        return $this->assignTechnicians($ticket, [$technician->id], $assigner, $notes, $priority);
    }

    /**
     * Mark work started by technician.
     */
    public function startWork(Ticket $ticket, User $user, ?string $workNotes = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $user, $workNotes) {
            $fromStatus = $ticket->status;
            $ticket->status = 'in_progress';
            $ticket->work_started_at = $ticket->work_started_at ?? now();
            $ticket->save();

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => 'in_progress',
                'action_label' => 'Work Started',
                'comment' => $workNotes ?: "Work started by {$user->name}",
                'is_visible_to_complainant' => true,
            ]);

            if ($workNotes) {
                TicketComment::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'comment' => $workNotes,
                    'is_internal' => false,
                    'type' => 'investigation',
                ]);
            }

            $this->auditLogService->log(
                action: 'work_started',
                auditable: $ticket,
                description: "Work started on ticket {$ticket->tracking_id} by {$user->name}"
            );

            $this->notificationService->notifyComplainant(
                $ticket,
                'work_started',
                'Work Started on Your Complaint',
                "Work has started on your complaint {$ticket->tracking_id}. The assigned technician is investigating the issue."
            );

            return $ticket;
        });
    }

    /**
     * Update an individual technician's assignment status.
     */
    public function updateTechnicianAssignmentStatus(Ticket $ticket, User $technician, string $status, ?string $remarks = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $technician, $status, $remarks) {
            $assignment = TicketAssignment::where('ticket_id', $ticket->id)
                ->where('assigned_to_user_id', $technician->id)
                ->where('is_active', true)
                ->first();

            if (! $assignment) {
                $assignment = TicketAssignment::create([
                    'ticket_id' => $ticket->id,
                    'assigned_to_user_id' => $technician->id,
                    'assigned_by_user_id' => $technician->id,
                    'status' => $status,
                    'notes' => null,
                    'remarks' => $remarks,
                    'started_at' => now(),
                    'completed_at' => $status === 'completed' ? now() : null,
                    'assigned_at' => now(),
                    'is_active' => true,
                ]);
            } else {
                $assignment->status = $status;
                if ($remarks !== null) {
                    $assignment->remarks = $remarks;
                }
                if ($status === 'completed') {
                    $assignment->completed_at = now();
                } elseif ($status === 'in_progress') {
                    $assignment->started_at = $assignment->started_at ?? now();
                    $assignment->completed_at = null;
                }
                $assignment->save();
            }

            $statusLabel = match ($status) {
                'completed' => 'Completed / Resolved',
                'on_hold' => 'On Hold',
                default => 'In Progress',
            };

            // Status history
            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $technician->id,
                'from_status' => $ticket->status,
                'to_status' => $ticket->status,
                'action_label' => "Technician Progress: {$technician->name}",
                'comment' => "{$technician->name} updated task status to {$statusLabel}.".($remarks ? " Remarks: {$remarks}" : ''),
                'is_visible_to_complainant' => true,
            ]);

            // Add comment in ticket timeline
            if ($remarks) {
                TicketComment::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $technician->id,
                    'comment' => "[{$technician->name} — Status: {$statusLabel}] {$remarks}",
                    'is_internal' => false,
                    'type' => 'investigation',
                ]);
            }

            // Check if all active assignments are now completed
            $freshTicket = $ticket->fresh(['activeAssignments.technician']);
            if ($freshTicket->areAllAssignmentsCompleted()) {
                // All assigned technicians finished their parts -> close ticket
                $fromStatus = $ticket->status;
                $ticket->status = 'closed';
                $ticket->completed_at = now();
                $ticket->closed_at = now();

                $summaries = $freshTicket->activeAssignments
                    ->map(fn ($a) => "{$a->technician?->name}: ".($a->remarks ?: 'Task completed'))
                    ->filter()
                    ->join(' | ');

                $ticket->resolution_summary = $summaries ?: 'All assigned tasks marked completed.';
                $ticket->save();

                TicketStatusHistory::create([
                    'ticket_id' => $ticket->id,
                    'changed_by_user_id' => $technician->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'closed',
                    'action_label' => 'All Assignments Completed & Closed',
                    'comment' => "All assigned staff have completed their tasks. Complaint marked resolved and closed. Resolution: {$ticket->resolution_summary}",
                    'is_visible_to_complainant' => true,
                ]);

                $this->auditLogService->log(
                    action: 'work_completed',
                    auditable: $ticket,
                    description: "Ticket {$ticket->tracking_id} closed as all assigned staff completed tasks."
                );

                $this->notificationService->notifyComplainant(
                    $ticket,
                    'confirmed_resolved',
                    'Complaint Marked Resolved & Closed',
                    "Your complaint {$ticket->tracking_id} has been marked as resolved and closed. All assigned technicians have finished work. Resolution: {$ticket->resolution_summary}. If the issue still persists, you can report it again using the portal."
                );

                $this->notificationService->notifyItLeadership(
                    $ticket,
                    'closed',
                    'Complaint Closed - All Tasks Completed',
                    "Complaint {$ticket->tracking_id} was automatically closed as all assigned technicians marked their tasks completed."
                );
            } else {
                $this->notificationService->notifyItLeadership(
                    $ticket,
                    'task_progress',
                    "Task Progress: {$ticket->tracking_id}",
                    "{$technician->name} updated task status on {$ticket->tracking_id} to {$statusLabel}.".($remarks ? " Note: {$remarks}" : '')
                );
            }

            return $ticket;
        });
    }

    /**
     * Mark work as resolved and close the ticket immediately.
     */
    public function markWorkCompleted(Ticket $ticket, User $user, string $resolutionSummary): Ticket
    {
        return DB::transaction(function () use ($ticket, $user, $resolutionSummary) {
            $fromStatus = $ticket->status;
            $ticket->status = 'closed';
            $ticket->completed_at = now();
            $ticket->closed_at = now();
            $ticket->resolution_summary = $resolutionSummary;
            $ticket->save();

            // Mark all active assignments as completed
            TicketAssignment::where('ticket_id', $ticket->id)
                ->where('is_active', true)
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'remarks' => $resolutionSummary,
                ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => 'closed',
                'action_label' => 'Resolved & Closed',
                'comment' => "Resolved and closed by {$user->name}. Action taken: {$resolutionSummary}",
                'is_visible_to_complainant' => true,
            ]);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'comment' => "Resolution Summary: {$resolutionSummary}",
                'is_internal' => false,
                'type' => 'resolution_summary',
            ]);

            $this->auditLogService->log(
                action: 'work_completed',
                auditable: $ticket,
                description: "Ticket {$ticket->tracking_id} marked resolved and closed by {$user->name}"
            );

            $this->notificationService->notifyComplainant(
                $ticket,
                'confirmed_resolved',
                'Complaint Marked Resolved & Closed',
                "Your complaint {$ticket->tracking_id} has been marked as resolved and closed. Resolution: {$resolutionSummary}. If the issue still persists, you can report it again using the portal."
            );

            return $ticket;
        });
    }

    /**
     * Complainant confirms issue is resolved.
     */
    public function confirmResolved(Ticket $ticket, User $complainant, ?int $rating = null, ?string $feedbackComments = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $complainant, $rating, $feedbackComments) {
            $fromStatus = $ticket->status;
            $ticket->status = 'closed';
            $ticket->confirmed_resolved_at = now();
            $ticket->closed_at = now();
            $ticket->save();

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $complainant->id,
                'from_status' => $fromStatus,
                'to_status' => 'closed',
                'action_label' => 'Resolution Confirmed',
                'comment' => 'Complainant confirmed that the issue is successfully resolved. Ticket closed.',
                'is_visible_to_complainant' => true,
            ]);

            if ($rating !== null) {
                TicketFeedback::updateOrCreate(
                    ['ticket_id' => $ticket->id],
                    [
                        'user_id' => $complainant->id,
                        'rating' => max(1, min(5, $rating)),
                        'comments' => $feedbackComments,
                    ]
                );
            }

            $this->auditLogService->log(
                action: 'confirmed_resolved',
                auditable: $ticket,
                description: "Ticket {$ticket->tracking_id} confirmed resolved and closed by {$complainant->name}"
            );

            $this->notificationService->notifyComplainant(
                $ticket,
                'confirmed_resolved',
                'Complaint Confirmed Resolved & Closed',
                "Thank you. Your complaint {$ticket->tracking_id} has been confirmed resolved and officially closed."
            );

            $this->notificationService->notifyTechnician(
                $ticket,
                'confirmed_resolved',
                'Complaint Confirmed Resolved and Closed',
                "Complainant {$complainant->name} confirmed that complaint {$ticket->tracking_id} is resolved."
            );

            $this->notificationService->notifyItLeadership(
                $ticket,
                'confirmed_resolved',
                'Complaint Closed - Resolution Confirmed',
                "Complaint {$ticket->tracking_id} was confirmed resolved by {$complainant->name} and closed."
            );

            return $ticket;
        });
    }

    /**
     * Complainant reports issue persists and reopens the complaint.
     */
    public function reopenTicket(Ticket $ticket, User $complainant, string $reopenReason): Ticket
    {
        return DB::transaction(function () use ($ticket, $complainant, $reopenReason) {
            $fromStatus = $ticket->status;
            $ticket->status = 'reopened';
            $ticket->reopened_at = now();
            $ticket->reopen_reason = $reopenReason;
            $ticket->save();

            // Resume SLA
            $this->slaService->resumeSla($ticket);

            // Reset all active assignments back to in_progress
            TicketAssignment::where('ticket_id', $ticket->id)
                ->where('is_active', true)
                ->update([
                    'status' => 'in_progress',
                    'completed_at' => null,
                ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $complainant->id,
                'from_status' => $fromStatus,
                'to_status' => 'reopened',
                'action_label' => 'Complaint Reopened',
                'comment' => "Issue not resolved. Reason: {$reopenReason}",
                'is_visible_to_complainant' => true,
            ]);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $complainant->id,
                'comment' => "Issue Still Persists / Reopened: {$reopenReason}",
                'is_internal' => false,
                'type' => 'general',
            ]);

            $this->auditLogService->log(
                action: 'reopened_ticket',
                auditable: $ticket,
                description: "Ticket {$ticket->tracking_id} reopened by {$complainant->name}: {$reopenReason}"
            );

            $this->notificationService->notifyComplainant(
                $ticket,
                'reopened',
                'Complaint Reopened',
                "Your complaint {$ticket->tracking_id} has been reopened because the issue persists: {$reopenReason}. Our IT team has been notified to resume work."
            );

            $this->notificationService->notifyTechnician(
                $ticket,
                'reopened',
                'Complaint Reopened - Action Required',
                "Complaint {$ticket->tracking_id} has been reopened by {$complainant->name}. Reason: {$reopenReason}"
            );

            $this->notificationService->notifyItLeadership(
                $ticket,
                'reopened',
                'Complaint Reopened',
                "Complaint {$ticket->tracking_id} was reopened by {$complainant->name}. Reason: {$reopenReason}"
            );

            return $ticket;
        });
    }

    /**
     * Request additional information from complainant.
     */
    public function requestAdditionalInformation(Ticket $ticket, User $user, string $requestMessage): Ticket
    {
        return DB::transaction(function () use ($ticket, $user, $requestMessage) {
            $fromStatus = $ticket->status;
            $ticket->status = 'awaiting_information';
            $this->slaService->pauseSla($ticket);
            $ticket->save();

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by_user_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => 'awaiting_information',
                'action_label' => 'Information Requested',
                'comment' => $requestMessage,
                'is_visible_to_complainant' => true,
            ]);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'comment' => $requestMessage,
                'is_internal' => false,
                'type' => 'info_request',
            ]);

            $this->auditLogService->log(
                action: 'info_requested',
                auditable: $ticket,
                description: "Additional info requested for {$ticket->tracking_id} by {$user->name}"
            );

            $this->notificationService->notifyComplainant(
                $ticket,
                'info_requested',
                'Additional Information Required',
                "The IT support team has requested more details regarding complaint {$ticket->tracking_id}: {$requestMessage}"
            );

            return $ticket;
        });
    }

    /**
     * Add comment to ticket (public or internal).
     */
    public function addComment(Ticket $ticket, User $user, string $comment, bool $isInternal = false, string $type = 'general'): TicketComment
    {
        return DB::transaction(function () use ($ticket, $user, $comment, $isInternal, $type) {
            $ticketComment = TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'comment' => $comment,
                'is_internal' => $isInternal,
                'type' => $type,
            ]);

            // If complainant replies while awaiting information, resume work/assigned
            if ($ticket->status === 'awaiting_information' && $user->id === $ticket->complainant_id) {
                $fromStatus = $ticket->status;
                $newStatus = $ticket->assigned_technician_id ? 'in_progress' : 'submitted';
                $ticket->status = $newStatus;
                $this->slaService->resumeSla($ticket);
                $ticket->save();

                TicketStatusHistory::create([
                    'ticket_id' => $ticket->id,
                    'changed_by_user_id' => $user->id,
                    'from_status' => $fromStatus,
                    'to_status' => $newStatus,
                    'action_label' => 'Information Provided by Complainant',
                    'comment' => 'Complainant responded with requested details.',
                    'is_visible_to_complainant' => true,
                ]);

                $this->notificationService->notifyTechnician(
                    $ticket,
                    'info_provided',
                    'Complainant Responded',
                    "The complainant has provided the requested details for {$ticket->tracking_id}: {$comment}"
                );
            } elseif (! $isInternal && $user->id !== $ticket->complainant_id) {
                // Public technician update
                $this->notificationService->notifyComplainant(
                    $ticket,
                    'progress_update',
                    'New Progress Update on Complaint',
                    "A progress update was added to your complaint {$ticket->tracking_id}: {$comment}"
                );
            }

            return $ticketComment;
        });
    }
}
