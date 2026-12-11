<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'in_progress';
    }

    public function getTabs(): array
    {
        return [
            'submitted' => Tab::make('Submitted')
                ->icon('heroicon-m-inbox-arrow-down')
                ->badge(fn () => $this->getTicketCount(['submitted', 'under_review']))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['submitted', 'under_review'])->reorder('submitted_at', 'desc')->orderBy('id', 'desc')),

            'in_progress' => Tab::make('In Progress')
                ->icon('heroicon-m-arrow-path')
                ->badge(fn () => $this->getTicketCount(['in_progress', 'assigned', 'reopened', 'awaiting_information', 'on_hold']))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['in_progress', 'assigned', 'reopened', 'awaiting_information', 'on_hold'])->reorder('created_at', 'desc')->orderBy('id', 'desc')),

            'closed' => Tab::make('Closed')
                ->icon('heroicon-m-check-circle')
                ->badge(fn () => $this->getTicketCount('closed'))
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'closed')->reorder()->orderByRaw('COALESCE(closed_at, completed_at, updated_at) DESC')->orderBy('id', 'desc')),

            'all' => Tab::make('All Complaints')
                ->icon('heroicon-m-ticket')
                ->badge(fn () => $this->getTicketCount())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->reorder('created_at', 'desc')->orderBy('id', 'desc')),
        ];
    }

    protected function getDefaultTableSortColumn(): ?string
    {
        return $this->activeTab === 'closed' ? 'closed_at' : 'created_at';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'desc';
    }

    protected function getTicketCount(array|string|null $status = null): int
    {
        $user = auth()->user();
        $query = Ticket::query();

        if ($user) {
            $query->accessibleBy($user);
        }

        if ($status !== null) {
            if (is_array($status)) {
                $query->whereIn('status', $status);
            } else {
                $query->where('status', $status);
            }
        }

        return $query->count();
    }
}
