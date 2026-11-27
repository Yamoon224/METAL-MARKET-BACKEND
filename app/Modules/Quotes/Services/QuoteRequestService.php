<?php

namespace App\Modules\Quotes\Services;

use App\Models\QuoteRequest;
use App\Support\WhatsappLinkBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use InvalidArgumentException;

class QuoteRequestService
{
    public function __construct(private readonly WhatsappLinkBuilder $whatsappLinkBuilder) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): QuoteRequest
    {
        $data['reference'] = $this->uniqueReference();
        $data['status'] = QuoteRequest::STATUS_NEW;

        return QuoteRequest::create($data);
    }

    public function buildWhatsappLink(QuoteRequest $quoteRequest): string
    {
        $lines = [
            "Demande de devis {$quoteRequest->reference}",
            "Client : {$quoteRequest->customer_name} ({$quoteRequest->customer_phone})",
            "Projet : {$quoteRequest->project_description}",
        ];

        if ($quoteRequest->desired_items) {
            $lines[] = "Produits souhaités : {$quoteRequest->desired_items}";
        }

        return $this->whatsappLinkBuilder->build(implode("\n", $lines));
    }

    public function updateStatus(QuoteRequest $quoteRequest, string $status): QuoteRequest
    {
        $validStatuses = [
            QuoteRequest::STATUS_NEW,
            QuoteRequest::STATUS_CONTACTED,
            QuoteRequest::STATUS_CLOSED,
        ];

        if (! in_array($status, $validStatuses, true)) {
            throw new InvalidArgumentException("Statut de devis invalide : {$status}");
        }

        $quoteRequest->update(['status' => $status]);

        return $quoteRequest;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForAdmin(array $filters): LengthAwarePaginator
    {
        return QuoteRequest::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'DEV-'.Str::upper(Str::random(8));
        } while (QuoteRequest::where('reference', $reference)->exists());

        return $reference;
    }
}
