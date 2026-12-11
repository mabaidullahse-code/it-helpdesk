<?php

namespace App\Filament\Resources\Tickets;

use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Models\Asset;
use App\Models\ComplaintCategory;
use App\Models\ComplaintSubcategory;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Services\ReportExportService;
use App\Services\TicketWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static UnitEnum|string|null $navigationGroup = 'Complaints & Support Tickets';

    protected static ?string $navigationLabel = 'All Complaints';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && (bool) $user->is_active;
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isItHod();
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = parent::getEloquentQuery()
            ->with(['department', 'category', 'complainant', 'assignedTechnician', 'activeAssignments.technician'])
            ->latest('created_at');

        if ($user) {
            $query->accessibleBy($user);
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $count = static::getEloquentQuery()->open()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Incident Overview & Status')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 2, 'sm' => 2, 'md' => 4, 'lg' => 4])->schema([
                            TextEntry::make('tracking_id')
                                ->label('Tracking ID')
                                ->badge()
                                ->color('primary')
                                ->copyable()
                                ->weight('bold'),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', $state)))
                                ->color(fn ($record) => $record->status_badge_color),
                            TextEntry::make('priority')
                                ->label('Priority')
                                ->badge()
                                ->color(fn ($state) => match ($state) {
                                    'critical' => 'danger',
                                    'high' => 'warning',
                                    'medium' => 'info',
                                    default => 'secondary',
                                }),
                            TextEntry::make('department.name')
                                ->label('Department')
                                ->badge()
                                ->color('gray'),
                        ]),
                        TextEntry::make('title')
                            ->label('Complaint Title')
                            ->weight('bold')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Detailed Issue Description')
                            ->columnSpanFull(),
                    ]),

                Grid::make(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Technical Assignment & SLA Status')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextEntry::make('assigned_technicians_names')
                                        ->label('Assigned Staff')
                                        ->placeholder('Queue pending assignment')
                                        ->weight('bold'),
                                    TextEntry::make('assignment_progress')
                                        ->label('Assignment Progress')
                                        ->badge()
                                        ->color(fn ($state) => str_contains((string) $state, 'Completed') && ! str_starts_with((string) $state, '0/') ? 'success' : 'warning'),
                                    TextEntry::make('submitted_at')
                                        ->label('Submitted At')
                                        ->dateTime('d M Y, h:i A'),
                                    TextEntry::make('work_started_at')
                                        ->label('Work Started At')
                                        ->dateTime('d M Y, h:i A')
                                        ->placeholder('Not started yet'),
                                    TextEntry::make('sla_resolution_deadline')
                                        ->label('Resolution SLA Deadline')
                                        ->dateTime('d M Y, h:i A')
                                        ->color(fn ($record) => ($record->isOpen() && $record->sla_resolution_deadline && now()->gt($record->sla_resolution_deadline)) ? 'danger' : 'gray'),
                                ]),
                                TextEntry::make('resolution_summary')
                                    ->label('Resolution Summary & Actions Taken')
                                    ->visible(fn ($record) => ! empty($record->resolution_summary))
                                    ->weight('bold'),
                            ]),

                        Section::make('Location & Equipment Details')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextEntry::make('category.name')
                                        ->label('Service Category'),
                                    TextEntry::make('subcategory.name')
                                        ->label('Subcategory')
                                        ->placeholder('N/A'),
                                    TextEntry::make('location')
                                        ->label('Building / Block')
                                        ->placeholder('N/A'),
                                    TextEntry::make('room_number')
                                        ->label('Room / Office')
                                        ->placeholder('N/A'),
                                    TextEntry::make('asset.name')
                                        ->label('Linked Hardware Asset')
                                        ->placeholder('None specified'),
                                    TextEntry::make('impact_level')
                                        ->label('Impact Scope')
                                        ->placeholder('Individual Workstation'),
                                ]),
                            ]),
                    ]),

                Section::make('Assigned Staff & Individual Task Status')
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record->activeAssignments->isNotEmpty())
                    ->schema([
                        RepeatableEntry::make('activeAssignments')
                            ->label('')
                            ->schema([
                                Grid::make(['default' => 1, 'sm' => 2, 'md' => 4])->schema([
                                    TextEntry::make('technician.name')
                                        ->label('Staff Member')
                                        ->weight('bold'),
                                    TextEntry::make('status')
                                        ->label('Task Status')
                                        ->badge()
                                        ->color(fn ($record) => $record->status_badge_color)
                                        ->formatStateUsing(fn ($record) => $record->status_label),
                                    TextEntry::make('started_at')
                                        ->label('Started Work')
                                        ->dateTime('d M Y, h:i A')
                                        ->placeholder('Pending'),
                                    TextEntry::make('completed_at')
                                        ->label('Completed At')
                                        ->dateTime('d M Y, h:i A')
                                        ->placeholder('In progress'),
                                ]),
                                TextEntry::make('notes')
                                    ->label('Assignment Instructions')
                                    ->visible(fn ($record) => filled($record->notes))
                                    ->columnSpanFull(),
                                TextEntry::make('remarks')
                                    ->label('Staff Remarks / Actions Taken')
                                    ->visible(fn ($record) => filled($record->remarks))
                                    ->weight('bold')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Section::make('Supporting Documents & Attachments')
                    ->columnSpanFull()
                    ->visible(fn (Ticket $record) => $record->attachments()->exists())
                    ->schema([
                        ViewEntry::make('attachments_list')
                            ->label('')
                            ->view('filament.tickets.attachments'),
                    ]),

                Section::make('Activity Timeline & Communication History')
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('timeline')
                            ->view('filament.tickets.timeline-and-comments'),
                    ]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        /** @var User|null $authUser */
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->isSuperAdmin();

        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // Left Column (Span 2): Primary Complaint Details & Hardware/Location
                Group::make([
                    Section::make('Complaint Details')
                        ->description('Specify the issue summary, category, urgency, and comprehensive incident description.')
                        ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->schema([
                            TextInput::make('title')
                                ->label('Complaint Title / Short Summary')
                                ->required()
                                ->maxLength(255)
                                ->placeholder('e.g. Internet unreachable in Room 104 or Printer showing offline'),
                            Grid::make(['default' => 1, 'sm' => 2])->schema([
                                Select::make('category_id')
                                    ->label('Complaint Category')
                                    ->options(ComplaintCategory::where('is_active', true)->pluck('name', 'id'))
                                    ->reactive()
                                    ->afterStateUpdated(fn (callable $set) => $set('subcategory_id', null))
                                    ->required(),
                                Select::make('subcategory_id')
                                    ->label('Subcategory (Optional)')
                                    ->options(function (callable $get) {
                                        $catId = $get('category_id');
                                        if (! $catId) {
                                            return [];
                                        }

                                        return ComplaintSubcategory::where('category_id', $catId)
                                            ->where('is_active', true)
                                            ->pluck('name', 'id');
                                    })
                                    ->searchable()
                                    ->nullable(),
                            ]),
                            Textarea::make('description')
                                ->label('Detailed Description of the Issue')
                                ->required()
                                ->rows(5)
                                ->placeholder('Describe exactly what happened, error messages seen, and what actions were tried...'),
                            FileUpload::make('attachment_files')
                                ->label('Attach Supporting Documents (Optional)')
                                ->multiple()
                                ->disk('public')
                                ->directory('ticket-attachments')
                                ->visibility('public')
                                ->maxSize(2048)
                                ->maxFiles(5)
                                ->acceptedFileTypes([
                                    'application/pdf',
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                    'application/msword',
                                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                    'application/vnd.ms-excel',
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'text/plain',
                                ])
                                ->downloadable()
                                ->openable()
                                ->preserveFilenames()
                                ->helperText('Max 2 MB per file (up to 5 files). Allowed: PDF, JPG, PNG, WEBP, DOC/DOCX, XLS/XLSX, TXT.'),
                        ]),

                    Section::make('Location Details')
                        ->description('Physical office location for IT support dispatch.')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2])->schema([
                                TextInput::make('location')
                                    ->label('Building / Wing / Floor')
                                    ->placeholder('e.g. Admin Block, 1st Floor'),
                                TextInput::make('room_number')
                                    ->label('Room / Office / Workstation No.')
                                    ->placeholder('e.g. Room 104, Desk 3'),
                                /*
                                Select::make('asset_id')
                                    ->label('Affected Asset (Equipment Register)')
                                    ->options(function () use ($authUser) {
                                        $q = Asset::where('status', 'in_service');
                                        if ($authUser && ! $authUser->isItStaff()) {
                                            $q->where('department_id', $authUser->department_id);
                                        }

                                        return $q->pluck('name', 'id');
                                    })
                                    ->searchable()
                                    ->nullable(),
                                TextInput::make('asset_tag_or_serial')
                                    ->label('Asset Tag / Serial / Computer Name')
                                    ->placeholder('e.g. AST-2026-001 or Dell-PC-12'),
                                TextInput::make('affected_users_count')
                                    ->label('Estimated Affected Users')
                                    ->numeric()
                                    ->default(1),
                                Select::make('impact_level')
                                    ->label('Impact on Work')
                                    ->options([
                                        'Individual' => 'Individual Workstation Affected',
                                        'Office' => 'Office / Team Affected',
                                        'Department' => 'Entire Department Disrupted',
                                        'Organization' => 'Organization-Wide Failure',
                                    ])
                                    ->default('Individual'),
                                TextInput::make('preferred_visit_time')
                                    ->label('Preferred Visit Time (Optional)')
                                    ->placeholder('e.g. Between 11:00 AM and 1:00 PM')
                                    ->columnSpan(['default' => 1, 'sm' => 2]),
                                */
                            ]),
                            /*
                            Textarea::make('additional_info')
                                ->label('Additional Information / Remarks')
                                ->rows(2)
                                ->placeholder('Any access prerequisites, gate pass requirements, or alternative contacts...'),
                            */
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                // Right Column (Span 1): Complainant Selection (Super Admin only) & SLA Reference
                Group::make([
                    Section::make('Complainant Account')
                        ->description('Select the staff member on whose behalf this ticket is lodged.')
                        ->icon(Heroicon::OutlinedUserCircle)
                        ->visible(fn (string $operation) => auth()->user()?->isSuperAdmin() || ($operation === 'edit' && auth()->user()?->isItHod()))
                        ->schema([
                            Select::make('complainant_id')
                                ->label('Lodging For Employee / User')
                                ->options(function () {
                                    return User::where('is_active', true)
                                        ->with('department')
                                        ->get()
                                        ->mapWithKeys(function (User $u) {
                                            $dept = $u->department?->name ? " ({$u->department->name})" : '';

                                            return [$u->id => "{$u->name} - {$u->username}{$dept}"];
                                        });
                                })
                                ->searchable()
                                ->preload()
                                ->default($authUser?->id)
                                ->reactive()
                                ->afterStateUpdated(function (callable $set, $state) {
                                    if ($state) {
                                        $selectedUser = User::find($state);
                                        if ($selectedUser) {
                                            $set('department_id', $selectedUser->department_id);
                                        }
                                    }
                                })
                                ->required(),
                            Select::make('department_id')
                                ->label('Complainant Department')
                                ->options(Department::where('is_active', true)->pluck('name', 'id'))
                                ->default($authUser?->department_id)
                                ->searchable()
                                ->required(),
                        ]),

                    Section::make('Administrative & Timeline Overrides')
                        ->description('Edit complaint dates, priority, status, and resolution details.')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->visible(fn (string $operation) => $operation === 'edit' && (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()))
                        ->schema([
                            DateTimePicker::make('submitted_at')
                                ->label('Complaint Date & Time (Submitted At)')
                                ->seconds(false)
                                ->required(),
                            Select::make('priority')
                                ->label('Priority')
                                ->options([
                                    'low' => 'Low',
                                    'medium' => 'Medium',
                                    'high' => 'High',
                                    'critical' => 'Critical',
                                ])
                                ->required(),
                            Select::make('status')
                                ->label('Status')
                                ->options([
                                    'submitted' => 'Submitted',
                                    'under_review' => 'Under Review',
                                    'assigned' => 'Assigned',
                                    'in_progress' => 'In Progress',
                                    'awaiting_information' => 'Awaiting Information',
                                    'on_hold' => 'On Hold',
                                    'awaiting_confirmation' => 'Awaiting Confirmation',
                                    'reopened' => 'Reopened',
                                    'escalated' => 'Escalated',
                                    'closed' => 'Closed',
                                    'cancelled' => 'Cancelled',
                                ])
                                ->required(),
                            DateTimePicker::make('assigned_at')
                                ->label('Assigned Date & Time')
                                ->seconds(false)
                                ->nullable(),
                            DateTimePicker::make('work_started_at')
                                ->label('Work Started Date & Time')
                                ->seconds(false)
                                ->nullable(),
                            DateTimePicker::make('completed_at')
                                ->label('Completed Date & Time')
                                ->seconds(false)
                                ->nullable(),
                            DateTimePicker::make('closed_at')
                                ->label('Closed Date & Time')
                                ->seconds(false)
                                ->nullable(),
                            Textarea::make('resolution_summary')
                                ->label('Resolution Summary')
                                ->rows(3)
                                ->nullable(),
                        ]),

                    Section::make('Helpdesk Guidelines & SLA')
                        ->description('Expected response windows based on priority level.')
                        ->icon(Heroicon::OutlinedInformationCircle)
                        ->schema([
                            View::make('filament.tickets.sla-guidelines'),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tracking_id')
                    ->label('Tracking ID')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->limit(35)
                    ->weight('bold'),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'info',
                        default => 'secondary',
                    })
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', $state)))
                    ->color(fn ($record) => $record->status_badge_color)
                    ->sortable(),
                TextColumn::make('assigned_technicians_names')
                    ->label('Assigned Staff')
                    ->placeholder('Unassigned')
                    ->badge()
                    ->separator(',')
                    ->color('primary')
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('activeAssignments.technician', function ($tq) use ($search) {
                            $tq->where('name', 'like', "%{$search}%");
                        })->orWhereHas('assignedTechnician', function ($tq) use ($search) {
                            $tq->where('name', 'like', "%{$search}%");
                        });
                    }),
                TextColumn::make('assignment_progress')
                    ->label('Staff Progress')
                    ->badge()
                    ->color(fn ($state) => str_contains((string) $state, 'Completed') && ! str_starts_with((string) $state, '0/') ? 'success' : 'warning'),
                TextColumn::make('complainant.name')
                    ->label('Complainant')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                TextColumn::make('closed_at')
                    ->label('Closed')
                    ->dateTime('d M Y, h:i A')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sla_resolution_deadline')
                    ->label('SLA Target')
                    ->dateTime('d M, h:i A')
                    ->color(fn ($record) => ($record->isOpen() && $record->sla_resolution_deadline && now()->gt($record->sla_resolution_deadline)) ? 'danger' : 'gray')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'submitted' => 'Submitted',
                        'under_review' => 'Under Review',
                        'assigned' => 'Assigned',
                        'in_progress' => 'In Progress',
                        'awaiting_information' => 'Awaiting Information',
                        'on_hold' => 'On Hold',
                        'awaiting_confirmation' => 'Awaiting Confirmation',
                        'reopened' => 'Reopened',
                        'escalated' => 'Escalated',
                        'closed' => 'Closed',
                        'cancelled' => 'Cancelled',
                    ]),
                SelectFilter::make('priority')
                    ->options([
                        'critical' => 'Critical',
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                    ]),
                SelectFilter::make('department')
                    ->relationship('department', 'name'),
                SelectFilter::make('category')
                    ->relationship('category', 'name'),
                SelectFilter::make('assigned_technician_id')
                    ->label('Staff Member')
                    ->options(fn () => User::getAssignableTechnicians())
                    ->query(function (Builder $query, array $data) {
                        if (! empty($data['value'])) {
                            $techId = $data['value'];
                            $query->where(function ($q) use ($techId) {
                                $q->where('assigned_technician_id', $techId)
                                    ->orWhereHas('activeAssignments', fn ($aq) => $aq->where('assigned_to_user_id', $techId));
                            });
                        }
                    }),
                Filter::make('overdue')
                    ->label('Overdue / SLA Breached')
                    ->query(fn ($q) => $q->overdue()),
                Filter::make('unassigned')
                    ->label('Unassigned Complaints')
                    ->query(fn ($q) => $q->unassigned()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Ticket $record): bool => static::canEdit($record)),

                // Assign or Reassign Technicians (IT HOD / Super Admin)
                Action::make('assign')
                    ->label(fn ($record) => count($record->getActiveAssignedUserIds()) > 0 ? 'Reassign' : 'Assign')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->visible(fn ($record) => (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()) && ! $record->isClosed())
                    ->form([
                        Select::make('technician_ids')
                            ->label('Select Technicians / Staff (Multiple Allowed)')
                            ->multiple()
                            ->options(fn () => User::getAssignableTechnicians())
                            ->default(fn (?Ticket $record) => $record ? $record->getActiveAssignedUserIds() : [])
                            ->searchable()
                            ->required(),
                        Select::make('priority')
                            ->label('Priority Level')
                            ->options([
                                'low' => 'Low — Minor routine assistance',
                                'medium' => 'Medium — Single user disruption',
                                'high' => 'High — Departmental disruption',
                                'critical' => 'Critical — Organization-wide outage',
                            ])
                            ->default(fn (?Ticket $record) => $record?->priority ?? 'medium')
                            ->required(),
                        Textarea::make('notes')
                            ->label('Assignment Instructions / Notes')
                            ->rows(2),
                    ])
                    ->action(function (Ticket $record, array $data) {
                        app(TicketWorkflowService::class)->assignTechnicians(
                            $record,
                            $data['technician_ids'],
                            auth()->user(),
                            $data['notes'] ?? null,
                            $data['priority'] ?? null
                        );
                        Notification::make()
                            ->title('Technicians Assigned')
                            ->body("Ticket {$record->tracking_id} successfully assigned to staff.")
                            ->success()
                            ->send();
                    }),

                // Update Individual Task Status (Assigned Staff / IT HOD / Super Admin)
                Action::make('update_individual_status')
                    ->label('Update Status')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('info')
                    ->visible(fn ($record) => ! $record->isClosed() &&
                        ($record->isAssignedTo(auth()->user()) || auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()))
                    ->form(function (Ticket $record) {
                        $user = auth()->user();
                        $isLeadership = $user?->isSuperAdmin() || $user?->isItHod();
                        $activeAssignedIds = $record->getActiveAssignedUserIds();

                        $schema = [];

                        if ($isLeadership && count($activeAssignedIds) > 1 && ! in_array($user->id, $activeAssignedIds, true)) {
                            $schema[] = Select::make('technician_id')
                                ->label('Update Status For Staff Member')
                                ->options(function () use ($activeAssignedIds) {
                                    return User::whereIn('id', $activeAssignedIds)->pluck('name', 'id');
                                })
                                ->default($activeAssignedIds[0] ?? null)
                                ->required();
                        }

                        $currentAssignment = TicketAssignment::where('ticket_id', $record->id)
                            ->where('assigned_to_user_id', $user->id)
                            ->where('is_active', true)
                            ->first();

                        $schema[] = Select::make('status')
                            ->label('Individual Assignment Status')
                            ->options([
                                'in_progress' => 'In Progress (Working on this task)',
                                'on_hold' => 'On Hold (Waiting for spare parts / user availability)',
                                'completed' => 'Completed / Resolved (My task is finished)',
                            ])
                            ->default($currentAssignment?->status ?? 'in_progress')
                            ->required();

                        $schema[] = Textarea::make('remarks')
                            ->label('Work Notes / Resolution Remarks')
                            ->placeholder('Describe what was diagnosed, repaired, or actions taken...')
                            ->default($currentAssignment?->remarks)
                            ->required(fn ($get) => $get('status') === 'completed')
                            ->rows(3);

                        return $schema;
                    })
                    ->action(function (Ticket $record, array $data) {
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
                    ->visible(fn ($record) => in_array($record->status, ['assigned', 'reopened'], true) &&
                        (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || $record->isAssignedTo(auth()->user())))
                    ->form([
                        Textarea::make('work_notes')
                            ->label('Initial Investigation Notes (Optional)')
                            ->rows(2),
                    ])
                    ->action(function (Ticket $record, array $data) {
                        app(TicketWorkflowService::class)->startWork($record, auth()->user(), $data['work_notes'] ?? null);
                        Notification::make()
                            ->title('Work Started')
                            ->body("Ticket {$record->tracking_id} marked In Progress.")
                            ->info()
                            ->send();
                    }),

                // Mark Resolved & Close (Assigned Technician / IT HOD / Super Admin)
                Action::make('mark_completed')
                    ->label('Mark Resolved')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => in_array($record->status, ['in_progress', 'reopened', 'awaiting_confirmation'], true) &&
                        (auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod() || $record->isAssignedTo(auth()->user())))
                    ->form([
                        Textarea::make('resolution_summary')
                            ->label('Resolution Summary & Actions Taken')
                            ->required()
                            ->rows(3)
                            ->placeholder('Describe the diagnosis, hardware replacement, network fixes, or actions taken to resolve the issue...'),
                    ])
                    ->action(function (Ticket $record, array $data) {
                        app(TicketWorkflowService::class)->markWorkCompleted($record, auth()->user(), $data['resolution_summary']);
                        Notification::make()
                            ->title('Complaint Resolved & Closed')
                            ->body("Ticket {$record->tracking_id} marked resolved and closed.")
                            ->success()
                            ->send();
                    }),

                // Reopen Complaint / Report Again (Complainant can click if closed and issue persists)
                Action::make('reopen')
                    ->label('No, Issue Still Persists')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['closed', 'awaiting_confirmation'], true) &&
                        (auth()->id() === $record->complainant_id || auth()->user()?->isSuperAdmin() || auth()->user()?->isItHod()))
                    ->form([
                        Textarea::make('reopen_reason')
                            ->label('Reason Issue Still Persists')
                            ->required()
                            ->rows(3)
                            ->placeholder('Please describe why the issue still persists or what remaining problem you are experiencing...'),
                    ])
                    ->action(function (Ticket $record, array $data) {
                        app(TicketWorkflowService::class)->reopenTicket($record, auth()->user(), $data['reopen_reason']);
                        Notification::make()
                            ->title('Complaint Reopened')
                            ->body("Complaint {$record->tracking_id} has been reopened. Assigned technician and HOD have been notified.")
                            ->danger()
                            ->send();
                    }),

                // Print PDF report
                Action::make('print_pdf')
                    ->label('Print Report')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->action(function (Ticket $record) {
                        return app(ReportExportService::class)->generateTicketPdf($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => static::canDeleteAny()),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'create' => CreateTicket::route('/create'),
            'view' => ViewTicket::route('/{record}'),
            'edit' => EditTicket::route('/{record}/edit'),
        ];
    }
}
