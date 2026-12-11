<?php

namespace App\Livewire\Imports;

use App\Domain\Data\Import\ImportResult;
use App\Domain\Exceptions\InvalidStatementException;
use App\Models\Account;
use App\Support\Accounts\SelectedAccount;
use App\Services\Imports\Mt5\Mt5StatementImporter;
use Fooino\Core\Facades\Date as FooinoDate;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Title('Import statement')]
final class Create extends Component
{
    use WithFileUploads;

    public TemporaryUploadedFile|null $statement = null;

    public string|null $account_id = null;

    public string|null $statement_timezone = null;

    public bool $includeCancelledOrders = true;

    /** @var array<string, mixed>|null */
    public array|null $preview = null;

    /** @var array<string, mixed>|null */
    public array|null $result = null;

    public string $stage = 'upload';

    /**
     * Select the first account by default.
     */
    public function mount(): void
    {
        $this->account_id = (string) (app(SelectedAccount::class)->id() ?? Account::query()->orderedByPriority()->value('id') ?? '');
    }

    /**
     * Parse the uploaded file and show a safe preview.
     */
    public function analyze(): void
    {
        $validated = $this->doValidation();

        $this->account_id = $validated['account_id'];
        $this->statement_timezone = $validated['statement_timezone'];

        try {
            $preview = app(Mt5StatementImporter::class)->analyze(
                contents: $this->contents(),
                accountId: (int) $validated['account_id'],
                statementTimezone: $validated['statement_timezone'],
                includeCancelledOrders: $this->includeCancelledOrders,
            );
        } catch (InvalidStatementException $exception) {
            $this->addError(name: 'statement', message: $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError(name: 'statement', message: 'The statement could not be analyzed. Is this an MT5 HTML trade history report?');

            return;
        }

        $this->preview = $preview->toArray();
        $this->result = null;
        $this->stage = 'preview';
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->account_id = (string) nullIfBlank(value: $this->account_id);
        $this->statement_timezone = nullIfBlank(value: $this->statement_timezone);

        return $this->validate([
            'statement' => [
                'required',
                'file',
                'extensions:html,htm',
                'max:10240',
            ],
            'account_id' => [
                'required',
                'integer',
                Rule::exists(table: 'accounts', column: 'id'),
            ],
            'statement_timezone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (!is_string($value) || !FooinoDate::validateTimezone(timezone: $value)) {
                        $fail('Choose a valid timezone for the statement timestamps.');
                    }
                },
            ],
            'includeCancelledOrders' => [
                'boolean',
            ],
        ]);
    }

    /**
     * Commit the previewed statement.
     */
    public function import(): void
    {
        if ($this->preview === null) {
            return;
        }

        try {
            $result = app(Mt5StatementImporter::class)->import(
                contents: $this->contents(),
                accountId: (int) $this->account_id,
                statementTimezone: $this->statement_timezone,
                includeCancelledOrders: $this->includeCancelledOrders,
                originalFilename: $this->statement?->getClientOriginalName() ?? 'statement.html',
            );
        } catch (InvalidStatementException $exception) {
            $this->addError(name: 'statement', message: $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError(name: 'statement', message: 'The import failed before writing any trades. Check the file and try again.');

            return;
        }

        $this->result = $this->resultArray(result: $result);
        $this->stage = 'result';
        $this->dispatch('notify', message: sprintf('%d trades imported.', $result->imported), variant: 'success');
    }

    /**
     * Return to the upload step.
     */
    public function backToUpload(): void
    {
        $this->stage = 'upload';
        $this->preview = null;
        $this->result = null;
        $this->resetValidation();
    }

    /**
     * Start another import with the same account settings.
     */
    public function importAnother(): void
    {
        $this->statement = null;
        $this->preview = null;
        $this->result = null;
        $this->stage = 'upload';
        $this->resetValidation();
    }

    /**
     * Render the importer.
     */
    public function render(): View
    {
        return view(view: 'livewire.imports.create', data: [
            'accounts'  => Account::query()->orderedByPriority()->get(['id', 'name', 'client_id']),
            'timezones' => [
                'UTC'              => 'UTC',
                'Asia/Tehran'      => 'Asia/Tehran',
                'Europe/Athens'    => 'Europe/Athens',
                'Europe/London'    => 'Europe/London',
                'America/New_York' => 'America/New_York',
            ],
        ])->title('Import statement');
    }

    /**
     * Read the temporary upload contents.
     */
    private function contents(): string
    {
        if ($this->statement === null) {
            throw new InvalidStatementException(message: 'Choose an MT5 HTML statement first.');
        }

        $contents = file_get_contents($this->statement->getRealPath());

        if (!is_string($contents) || $contents === '') {
            throw new InvalidStatementException(message: 'The uploaded statement is empty.');
        }

        return $contents;
    }

    /**
     * Convert the import result into Livewire-safe state.
     *
     * @return array<string, mixed>
     */
    private function resultArray(ImportResult $result): array
    {
        return [
            'batch_id'           => $result->batchId,
            'imported'           => $result->imported,
            'duplicates'         => $result->duplicates,
            'skipped_unresolved' => $result->skippedUnresolved,
            'skipped_invalid'    => $result->skippedInvalid,
            'warnings'           => $result->warnings,
        ];
    }
}
