<?php

namespace App\Livewire\Tags;

use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tags')]
final class Index extends Component
{
    public string|null $newTagName = null;

    public int|null $editingId = null;

    public string|null $editingName = null;

    /**
     * Create a tag from the quick-add field.
     */
    public function createTag(): void
    {
        $validated = $this->doValidation([
            'newTagName' => [
                'required',
                'string',
                'max:60',
                Rule::unique(table: 'tags', column: 'name'),
            ],
        ]);

        Tag::query()->create(['name' => $validated['newTagName']]);
        $this->newTagName = null;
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

        $validated = $this->doValidation([
            'editingName' => [
                'required',
                'string',
                'max:60',
                Rule::unique(table: 'tags', column: 'name')->ignore($this->editingId),
            ],
        ]);

        Tag::query()->findOrFail($this->editingId)->update(['name' => $validated['editingName']]);
        $this->cancelEdit();
        $this->dispatch('notify', message: 'Tag renamed.', variant: 'success');
    }

    /**
     * Stop renaming without changing the tag.
     */
    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editingName = null;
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
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function doValidation(array $rules): array
    {
        $this->newTagName = $this->newTagName === null ? null : nullIfBlank(value: $this->newTagName);
        $this->editingName = $this->editingName === null ? null : nullIfBlank(value: $this->editingName);

        return $this->validate($rules);
    }

    /**
     * Render the tag library with usage counts.
     */
    public function render(): View
    {
        return view(view: 'livewire.tags.index', data: [
            'tags' => Tag::query()->withCount('trades')->orderBy(column: 'name')->get(),
        ]);
    }
}
