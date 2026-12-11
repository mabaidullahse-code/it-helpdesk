<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Ticket $record */
        $record = $this->getRecord();
        $data['attachment_files'] = $record->attachments()
            ->pluck('file_path')
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Ticket $record */
        $attachmentFiles = $data['attachment_files'] ?? [];
        unset($data['attachment_files']);

        $record->update($data);

        if (is_array($attachmentFiles)) {
            $newPaths = array_values(array_filter($attachmentFiles, fn ($p) => is_string($p) && $p !== ''));
            $disk = Storage::disk('public');

            // Remove attachments that were removed in the edit form
            $existing = $record->attachments()->get();
            foreach ($existing as $att) {
                if (! in_array($att->file_path, $newPaths, true)) {
                    if ($disk->exists($att->file_path)) {
                        $disk->delete($att->file_path);
                    }
                    $att->delete();
                }
            }

            // Add newly uploaded attachments
            $existingPaths = $existing->pluck('file_path')->all();
            foreach ($newPaths as $filePath) {
                if (! in_array($filePath, $existingPaths, true)) {
                    TicketAttachment::create([
                        'ticket_id' => $record->id,
                        'uploaded_by_user_id' => auth()->id() ?? $record->complainant_id,
                        'file_name' => basename($filePath),
                        'file_path' => $filePath,
                        'file_size' => $disk->exists($filePath) ? $disk->size($filePath) : 0,
                        'file_type' => $disk->exists($filePath) ? ($disk->mimeType($filePath) ?: null) : null,
                        'is_internal' => false,
                    ]);
                }
            }
        }

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
