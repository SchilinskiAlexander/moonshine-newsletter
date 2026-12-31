<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\MoonShine;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\Rules\CampaignEditable;

/**
 * Felder kommen aus `CampaignResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<CampaignResource, Campaign>
 */
class CampaignFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'subject' => ['required', 'string', 'max:255', new CampaignEditable($item->getOriginal())],
            'preheader' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }
}
