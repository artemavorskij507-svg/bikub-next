<?php

return [
    'kicker' => 'BiKuBe ordresenter',
    'steps' => [
        'aria' => 'Ordreforløp', 'created' => 'Opprettet', 'dispatcher' => 'Kontroll',
        'courier' => 'Tildeling', 'en_route' => 'Utførelse', 'proof' => 'Bekreftelse', 'completed' => 'Fullført',
        'state_done' => 'Fullført', 'state_current' => 'Nåværende trinn', 'state_pending' => 'Venter',
    ],
    'now' => [
        'label' => 'Dette skjer nå',
        'submitted_title' => 'Ordren venter på kontroll', 'submitted_text' => 'BiKuBe kontrollerer forespørselen. En utfører er ikke tildelt ennå.',
        'accepted_title' => 'Ordren er tatt inn til behandling', 'accepted_text' => 'Se tildelingsstatus nedenfor. Kart vises bare ved aktiv tildeling og ekte GPS-data.',
        'in_progress_title' => 'Ordren utføres', 'in_progress_text' => 'Arbeidet har startet. BiKuBe viser ikke en oppdiktet rute eller ankomsttid.',
        'completed_title' => 'Operativt arbeid er fullført', 'completed_text' => 'Kontroller dokumentasjonen og bekreft resultatet separat, eller åpne en tvist.',
        'cancelled_title' => 'Ordren er kansellert', 'cancelled_text' => 'Aktiv utførelse er stoppet. Se årsak og betalingskonsekvens i ordren eller Support.',
        'default_title' => 'Status oppdateres', 'default_text' => 'BiKuBe viser bare bekreftede ordretilstander.',
    ],
    'map' => [
        'label' => 'Sporingsstatus for ordren', 'checking_gps' => 'Kontrollerer ekte GPS-data fra tildelt utfører …',
        'awaiting_real_ping' => 'Venter på et ekte GPS-signal.', 'no_estimate' => 'Nøyaktig tildelings- og ankomsttid er ikke kjent ennå.',
        'inactive' => 'Sporing er ikke aktiv', 'not_live' => 'IKKE DIREKTE', 'real_gps' => '● EKTE GPS', 'gps_check' => 'GPS-KONTROLL',
        'no_fake_marker' => 'Ingen ekte GPS-data — ingen markør vises.',
        'city_anchor' => 'Referanse for Narvik kommune. Dette er ikke utførerens posisjon.',
        'courier_popup' => 'Siste ekte posisjon fra tildelt utfører.',
        'updated_now' => '📍 Oppdatert nå', 'updated_seconds' => '📍 Oppdatert for :seconds sek. siden',
        'updated_minutes' => '📍 Oppdatert for :minutes min. siden', 'stale' => '⚠ Posisjonen er gammel — siste ekte signal vises',
    ],
    'metrics' => [
        'aria' => 'Ordresammendrag', 'payment' => 'Betaling', 'courier' => 'Utfører', 'tracking' => 'Sporing',
        'proof' => 'Utførelsesbevis', 'confirmation' => 'Kundens avgjørelse', 'payment_reserved' => 'Beløpet er reservert, ikke belastet', 'pending' => 'Venter',
    ],
    'next' => [
        'title' => 'Neste sikre handling', 'active' => 'Følg bekreftet status. Åpne Support fra ordren hvis informasjonen ikke endrer seg.',
        'closed' => 'Sporingen er avsluttet. Åpne Support hvis resultatet eller pengestatusen er uklar.',
        'proof_review' => 'Kontroller resultatet og utførelsesbeviset: godta det eller åpne en tvist.', 'support' => 'Åpne Support',
    ],
    'cancellation' => ['title'=>'Kansellering og betalingskonsekvens','reason'=>'Årsak til kansellering','reason_missing'=>'Årsak er ikke registrert','cancelled_at'=>'Kansellert','payment_consequence'=>'Betalingskonsekvens','provider_note'=>'Betalingsstatusen er faktisk; frigivelse eller refusjon hos leverandøren krever separat bekreftelse.'],
    'support_resolution' => ['title'=>'Løsning fra kundestøtte','summary'=>'Oppsummering av løsning','missing'=>'Ingen kundesynlig løsningsoppsummering er registrert.'],
];
