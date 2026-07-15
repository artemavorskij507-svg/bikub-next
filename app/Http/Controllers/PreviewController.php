<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PreviewController extends Controller
{
    private const DIRECTIONS = ["arctic-depth", "fjord-editorial", "northern-compass"];
    private const PAGES = ["dashboard", "order-detail", "new-order", "money-documents", "security"];

    public function show(Request $request, string $direction, string $page)
    {
        if (! in_array($direction, self::DIRECTIONS, true) || ! in_array($page, self::PAGES, true)) {
            abort(404);
        }
        $user = $request->user();
        $data = $this->sampleData($page);
        return view("preview.page", ["direction" => $direction, "page" => $page, "user" => $user, "data" => $data]);
    }

    private function sampleData(string $page): array
    {
        return match ($page) {
            "dashboard" => [
                "greeting" => "God ettermiddag",
                "name" => "UAT Customer",
                "activeOrders" => 1,
                "pendingActions" => 0,
                "weather" => "Narvik · −4 °C · klarvær",
            ],
            "order-detail" => [
                "number" => "UAT-COS-B3F29A0B",
                "title" => "Dagligvarer",
                "status" => "Godkjent",
                "amount" => "450,00 kr",
                "scheduled" => "17. juli 2026",
                "current" => "Godkjent",
                "next" => "Pågår",
                "action" => "Ingen handling kreves nå",
                "evidence" => "Ingen fullført dokumentasjon ennå",
            ],
            "new-order" => ["services" => [
                ["key" => "groceries", "label" => "Dagligvarer", "desc" => "Bestill dagligvarer via den eksisterende katalogen.", "tag" => "Katalog og utsjekk"],
                ["key" => "bulky", "label" => "Stor levering", "desc" => "Be om levering av store gjenstander.", "tag" => "Manuelt pristilbud"],
                ["key" => "errand", "label" => "Personlig ærend", "desc" => "Be om hjelp med et lokalt ærend.", "tag" => "Manuelt pristilbud"],
                ["key" => "pickup", "label" => "Henting i butikk", "desc" => "Henting i butikk via lenke eller varenummer.", "tag" => "Manuelt pristilbud"],
                ["key" => "moving", "label" => "Liten flytting", "desc" => "Be om tilbud på en liten flytting.", "tag" => "Manuelt pristilbud"],
            ]],
            "money-documents" => [
                "payments" => 0,
                "documents" => 0,
                "providers" => [
                    ["name" => "Stripe-kort", "ready" => false],
                    ["name" => "Vipps", "ready" => false],
                    ["name" => "Apple Pay", "ready" => false],
                    ["name" => "Google Pay", "ready" => false],
                ],
            ],
            "security" => ["emailVerified" => false, "twoFactor" => false, "passkeys" => false, "sessions" => 1],
            default => [],
        };
    }
}
