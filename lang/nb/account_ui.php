<?php

return [
    'common' => ['account' => 'Konto'],
    'dashboard' => [
        'tracking_title' => 'Sporingsstatus',
        'tracking_text' => 'Posisjonen til utføreren vises først etter en reell tildeling og et ferskt signal fra enheten.',
        'promise_title' => 'Din BiKuBe-konto',
    ],
    'orders' => [
        'quote_ready' => 'Tilbudet er klart: :amount :currency · betaling er ikke reservert ennå',
        'quote_accepted' => 'Tilbudet er godtatt · betalingsreservasjon er ikke startet',
        'quote_declined' => 'Tilbudet er avslått · ingen beløp er reservert',
    ],
    'support' => [
        'eyebrow' => 'Hjelp for kunder', 'title' => 'Kundestøtte', 'subtitle' => 'Henvendelser om bestillinger, betaling og kontotilgang', 'new' => 'Ny henvendelse', 'summary' => 'Oversikt over henvendelser',
        'active' => 'Aktive', 'finished' => 'Avsluttede', 'safe_next' => 'Gjelder saken en bestilling, åpne bestillingen og kontakt kundestøtte derfra.', 'open_orders' => 'Åpne bestillinger', 'updated' => 'Oppdatert',
        'empty_title' => 'Ingen henvendelser ennå', 'empty_text' => 'Opprett en henvendelse hvis du trenger hjelp med en bestilling, betaling eller konto.', 'first' => 'Opprett henvendelse',
        'create_title' => 'Opprett henvendelse',
        'create_subtitle' => 'Beskriv saken og knytt eventuelt en av bestillingene dine.',
        'order_label' => 'Tilknyttet bestilling',
        'order_none' => 'Ingen bestilling',
        'subject' => 'Emne',
        'subject_placeholder' => 'Beskriv saken kort',
        'category' => 'Kategori',
        'message' => 'Melding',
        'message_placeholder' => 'Hva skjedde, og hvilken løsning trenger du?',
        'submit' => 'Send henvendelse',
        'cancel' => 'Avbryt',
        'thread' => 'Samtale',
        'reply' => 'Svar',
        'reply_placeholder' => 'Legg til flere detaljer…',
        'send' => 'Send svar',
        'details' => 'Detaljer',
        'description' => 'Beskrivelse',
        'categories' => ['customer_question' => 'Generelt spørsmål', 'delivery_issue' => 'Oppdrag eller levering', 'payment_issue' => 'Betaling eller reservasjon', 'account_access' => 'Kontotilgang', 'other' => 'Annet'],
        'priority' => ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'normal' => 'Normal'],
        'status' => ['open' => 'Åpen', 'pending_customer' => 'Venter på kunden', 'pending_worker' => 'Venter på utfører', 'pending_internal' => 'Intern vurdering', 'escalated' => 'Eskalert', 'in_progress' => 'Under behandling', 'resolved' => 'Løst', 'closed' => 'Lukket', 'draft' => 'Utkast', 'submitted' => 'Sendt inn', 'quote_prepared' => 'Prisforslag klart', 'accepted' => 'Akseptert', 'assigned' => 'Utfører tildelt', 'en_route' => 'Utfører på vei', 'arrived' => 'Utfører ankommet', 'shopping' => 'Innkjøp pågår', 'picked_up' => 'Hentet', 'delivering' => 'Leveres', 'completed' => 'Fullført', 'cancelled' => 'Kansellert']
    ],
];
