<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Services\ReportExportService;
use App\Services\TicketWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Complaint')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn () => TicketResource::canEdit($this->getRecord())),

            // Assign / Reassign Technicians (IT HOD / Super Admin)
            Action::make('assign_technician')
                ->label(fn () => count($this->getRecord()->getActiveAssignedUserIds()) > 0 ? 'Reassign / Manage Technicians' : 'Assign Technicians')
                ->icon('heroicon-o-user-plus')
                ->color('primary')
                ->visible(fn () => (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()) && ! $this->getRecord()->isClosed())
                ->form([
                    Select::make('technician_ids')
                        ->label('Select Technicians / Staff (Multiple Allowed)')
                        ->multiple()
                        ->options(fn () => User::getAssignableTechnicians())
                        ->default(fn () => $this->getRecord()->getActiveAssignedUserIds())
                        ->searchable()
                        ->required()
                        ->helperText('You can select one or multiple staff members to work on this complaint together.'),
                    Select::make('priority')
                        ->label('Priority Level')
                        ->options([
                            'low' => 'Low — Minor routine assistance',
                            'medium' => 'Medium — Single user disruption',
                            'high' => 'High — Departmental disruption',
                            'critical' => 'Critical — Organization-wide outage',
                        ])
                        ->default(fn () => $this->getRecord()->priority ?? 'medium')
                        ->required(),
                    Textarea::make('notes')
                        ->label('Assignment Instructions / Notes')
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->assignTechnicians(
                        $record,
                        $data['technician_ids'],
                        auth()->user(),
                        $data['notes'] ?? null,
                        $data['priority'] ?? null
                    );
                    Notification::make()
                        ->title('Technicians Assigned')
                        ->body("Ticket {$record->tracking_id} successfully assigned to staff. Complainant and technicians have been notified.")
                        ->success()
                        ->send();
                }),

            // Update Individual Technician Status (Assigned Staff / IT HOD / Super Admin)
            Action::make('update_individual_status')
                ->label('Update My Task Status')
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('info')
                ->visible(fn () => ! $this->getRecord()->isClosed() &&
                    ($this->getRecord()->isAssignedTo(auth()->user()) || auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()))
                ->form(function () {
                    $user = auth()->user();
                    $isLeadership = $user?->isSuperAdmin() || $user?->isItHod();
                    $activeAssignedIds = $this->getRecord()->getActiveAssignedUserIds();

                    $schema = [];

                    // If leadership and multiple technicians assigned, allow choosing which technician to update for
                    if ($isLeadership && count($activeAssignedIds) > 1 && ! in_array($user->id, $activeAssignedIds, true)) {
                        $schema[] = Select::make('technician_id')
                            ->label('Update Status For Staff Member')
                            ->options(function () use ($activeAssignedIds) {
                                return User::whereIn('id', $activeAssignedIds)->pluck('name', 'id');
                            })
                            ->default($activeAssignedIds[0] ?? null)
                            ->required();
                    }

                    $currentAssignment = TicketAssignment::where('ticket_id', $this->getRecord()->id)
                        ->where('assigned_to_user_id', $user->id)
                        ->where('is_active', true)
                        ->first();

                    $schema[] = Select::make('status')
                        ->label('My Individual Status')
                        ->options([
                            'in_progress' => 'In Progress (Currently addressing this complaint)',
                            'on_hold' => 'On Hold (Waiting for spare parts / user availability)',
                            'completed' => 'Completed / Resolved (My task is finished)',
                        ])
                        ->default($currentAssignment?->status ?? 'in_progress')
                        ->required();

                    $schema[] = Textarea::make('remarks')
                        ->label('Work Notes / Resolution Remarks')
                        ->placeholder('Describe what you diagnosed, repaired, or actions taken...')
                        ->default($currentAssignment?->remarks)
                        ->required(fn ($get) => $get('status') === 'completed')
                        ->rows(3);

                    return $schema;
                })
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    $targetUserId = $data['technician_id'] ?? auth()->id();
                    $targetUser = User::findOrFail($targetUserId);

                    app(TicketWorkflowService::class)->updateTechnicianAssignmentStatus(
                        $record,
                        $targetUser,
                        $data['status'],
                        $data['remarks'] ?? null
                    );

                    $record->refresh();
                    if ($record->isClosed()) {
                        Notification::make()
                            ->title('All Tasks Completed')
                            ->body("All assigned staff have finished their tasks. Complaint {$record->tracking_id} is now closed.")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Task Status Updated')
                            ->body("Status for {$targetUser->name} has been updated to ".ucfirst(str_replace('_', ' ', $data['status'])).'.')
                            ->info()
                            ->send();
                    }
                }),

            // Start Work (Assigned Technician / IT HOD)
            Action::make('start_work')
                ->label('Start Work')
                ->icon('heroicon-o-play')
                ->color('info')
                ->visible(fn () => in_array($this->getRecord()->status, ['assigned', 'reopened'], true) &&
                    (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || $this->getRecord()->isAssignedTo(auth()->user())))
                ->form([
                    Textarea::make('work_notes')
                        ->label('Initial Investigation Notes (Optional)')
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->startWork($record, auth()->user(), $data['work_notes'] ?? null);
                    Notification::make()
                        ->title('Work Started')
                        ->body("Ticket {$record->tracking_id} marked In Progress. Complainant notified via email.")
                        ->info()
                        ->send();
                }),

            // Mark Resolved (Assigned Technician / IT HOD / Super Admin)
            Action::make('mark_completed')
                ->label('Mark Resolved')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => in_array($this->getRecord()->status, ['in_progress', 'reopened', 'awaiting_confirmation'], true) &&
                    (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || $this->getRecord()->isAssignedTo(auth()->user())))
                ->form([
                    Textarea::make('resolution_summary')
                        ->label('Resolution Summary & Actions Taken')
                        ->required()
                        ->rows(3)
                        ->placeholder('Describe the hardware repair, replacement, network configuration, or actions taken...'),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->markWorkCompleted($record, auth()->user(), $data['resolution_summary']);
                    Notification::make()
                        ->title('Complaint Resolved & Closed')
                        ->body("Ticket {$record->tracking_id} has been marked resolved and closed.")
                        ->success()
                        ->send();
                }),

            // Reopen Complaint / Report Again (Complainant can click if closed and issue persists)
            Action::make('reopen')
                ->label('No, Issue Still Persists')
                ->icon('heroicon-o-arrow-path')
                ->color('danger')
                ->visible(fn () => in_array($this->getRecord()->status, ['closed', 'awaiting_confirmation'], true) &&
                    (auth()->id() === $this->getRecord()->complainant_id || auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()))
                ->form([
                    Textarea::make('reopen_reason')
                        ->label('Reason Issue Still Persists')
                        ->required()
                        ->rows(3)
                        ->placeholder('Please describe why the issue still persists or what remaining problem you are experiencing...'),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->reopenTicket($record, auth()->user(), $data['reopen_reason']);
                    Notification::make()
                        ->title('Complaint Reopened')
                        ->body("Complaint {$record->tracking_id} has been reopened. The assigned technician and HOD have been notified.")
                        ->danger()
                        ->send();
                }),

            // Public Reply / Progress Update
            Action::make('add_comment')
                ->label('Reply / Add Update')
                ->icon('heroicon-o-chat-bubble-bottom-center-text')
                ->color('gray')
                ->form([
                    Textarea::make('comment')
                        ->label('Your Message / Reply')
                        ->required()
                        ->rows(3)
                        ->placeholder('Write your reply or information update here...'),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->addComment(
                        ticket: $record,
                        user: auth()->user(),
                        comment: $data['comment'],
                        isInternal: false,
                        type: 'general'
                    );

                    Notification::make()
                        ->title('Reply Sent')
                        ->body('Your message has been posted. Notification email sent.')
                        ->success()
                        ->send();
                }),

            // Internal Technical Note (IT Personnel Only)
            Action::make('add_internal_note')
                ->label('Add Internal IT Note')
                ->icon('heroicon-o-lock-closed')
                ->color('warning')
                ->visible(fn () => auth()->user()?->isItStaff())
                ->form([
                    Textarea::make('comment')
                        ->label('Confidential Technical Troubleshooting Note')
                        ->helperText('Visible ONLY to IT staff members. Never disclosed to complainants.')
                        ->required()
                        ->rows(3)
                        ->placeholder('Diagnostic logs, router port tested, hardware replacement part numbers...'),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->addComment(
                        ticket: $record,
                        user: auth()->user(),
                        comment: $data['comment'],
                        isInternal: true,
                        type: 'investigation'
                    );

                    Notification::make()
                        ->title('Internal Note Saved')
                        ->body('Confidential technical note added.')
                        ->success()
                        ->send();
                }),

            // Request Information from Complainant
            Action::make('request_info')
                ->label('Request Info')
                ->icon('heroicon-o-question-mark-circle')
                ->color('amber')
                ->visible(fn () => auth()->user()?->isItStaff() && in_array($this->getRecord()->status, ['assigned', 'in_progress'], true))
                ->form([
                    Textarea::make('request_message')
                        ->label('Information Requested from Complainant')
                        ->required()
                        ->rows(3)
                        ->placeholder('Specify what details or tests are needed from the user...'),
                ])
                ->action(function (array $data) {
                    /** @var Ticket $record */
                    $record = $this->getRecord();
                    app(TicketWorkflowService::class)->requestAdditionalInformation(
                        ticket: $record,
                        user: auth()->user(),
                        requestMessage: $data['request_message']
                    );

                    Notification::make()
                        ->title('Information Requested')
                        ->body('Notification email sent to complainant.')
                        ->warning()
                        ->send();
                }),

            // Print Individual Report
            Action::make('print_pdf')
                ->label('Print Report')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->action(function () {
                    /** @var Ticket $record */
                    $record = $this->getRecord();

                    return app(ReportExportService::class)->generateTicketPdf($record);
                }),
        ];
    }
}
