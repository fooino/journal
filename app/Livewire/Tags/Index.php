<?php

declare(strict_types=1);

namespace App\Livewire\Tags;

use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tags')]
final class Index extends Component
{
    public string $newTagName = '';

    public ?int $editingId = null;

    public string $editingName = '';

    /**
     * Create a tag from the quick-add field.
     */
    public function createTag(): void
    {
        $validated = $this->validate([
            'newTagName' => ['required', 'string', 'max:60', Rule::unique(table: 'tags', column: 'name')],
        ]);

        Tag::query()->create(['name' => trim($validated['newTagName'])]);
        $this->newTagName = '';
        $this->dispatch('notify', message: 'Tag created.', variant: 'success');
    }

    /**
     * Begin renaming a tag.
     */
    public function startEditing(int $tagId): void
    {
        $tag = Tag::query()->findOrFail($tagId);
        $this->editingId = $tag->id;
        $this->editingName = $tag->name;
        $this->resetValidation();
    }

    /**
     * Persist a tag rename.
     */
    public function saveEdit(): void
    {
        if ($this->editingId === null) {
            return;
        }

        $validated = $this->validate([
            'editingName' => [
                'required',
                'string',
                'max:60',
                Rule::unique(table: 'tags', column: 'name')->ignore($this->editingId),
            ],
        ]);

        Tag::query()->findOrFail($this->editingId)->update(['name' => trim($validated['editingName'])]);
        $this->cancelEdit();
        $this->dispatch('notify', message: 'Tag renamed.', variant: 'success');
    }

    /**
     * Stop renaming without changing the tag.
     */
    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editingName = '';
        $this->resetValidation();
    }

    /**
     * Delete a tag and remove it from every trade.
     */
    public function deleteTag(int $tagId): void
    {
        Tag::query()->findOrFail($tagId)->delete();
        $this->dispatch('notify', message: 'Tag deleted.', variant: 'success');
    }

    /**
     * Render the tag library with usage counts.
     */
    public function render(): View
    {
        return view(view: 'livewire.tags.index', data: [
            'tags' => Tag::query()->withCount('trades')->orderBy('name')->get(),
        ]);
    }
}
