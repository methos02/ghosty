<?php

return [
    'username' => [
        'unique' => 'Deze gebruikersnaam is al in gebruik',
        'max' => 'De gebruikersnaam mag niet meer dan :max tekens bevatten',
        'reserved' => 'Deze gebruikersnaam is gereserveerd',
    ],
    'account' => [
        'username' => [
            'required' => 'De gebruikersnaam is verplicht',
            'min' => 'De gebruikersnaam moet minstens :min tekens bevatten',
        ],
        'locale' => [
            'in' => 'Deze taal wordt niet aangeboden',
        ],
        'notifications_enabled' => [
            'boolean' => 'De keuze voor notificaties moet waar of onwaar zijn',
        ],
        'disabled_notification_types' => [
            'array' => 'De lijst met uitgeschakelde notificaties is ongeldig',
            'in' => 'Dit type notificatie bestaat niet of kan niet worden uitgeschakeld',
        ],
        'email' => [
            'required' => 'Het e-mailadres is verplicht',
            'email' => 'Het e-mailadres moet geldig zijn',
            'unique' => 'Dit e-mailadres is al in gebruik',
        ],
        'current_password' => [
            'required' => 'Vul je huidige wachtwoord in',
            'current_password' => 'Het huidige wachtwoord is onjuist',
        ],
        'password' => [
            'required' => 'Het nieuwe wachtwoord is verplicht',
            'min' => 'Het wachtwoord moet minstens :min tekens bevatten',
            'confirmed' => 'De wachtwoorden komen niet overeen',
        ],
        'avatar' => [
            'required' => 'Kies een afbeelding',
            'mimes' => 'De afbeelding moet in JPG-, PNG- of WebP-formaat zijn',
            'max' => 'De afbeelding mag niet groter zijn dan :max kB',
        ],
    ],
    'register' => [
        'username' => [
            'required' => 'De gebruikersnaam is verplicht',
            'min' => 'De gebruikersnaam moet minstens 3 tekens bevatten',
        ],
        'email' => [
            'required' => 'Het e-mailadres is verplicht',
            'email' => 'Het e-mailadres moet geldig zijn',
            'unique' => 'Dit e-mailadres is al in gebruik',
        ],
        'password' => [
            'required' => 'Het wachtwoord is verplicht',
            'min' => 'Het wachtwoord moet minstens 8 tekens bevatten',
            'confirmed' => 'De wachtwoorden komen niet overeen',
        ],
    ],
    'novel' => [
        'title' => [
            'required' => 'De titel van de roman is verplicht',
            'min' => 'De titel moet minstens :min tekens bevatten',
        ],
        'genre' => [
            'required' => 'Het genre is verplicht',
            'exists' => 'Het geselecteerde genre is ongeldig',
        ],
        'language' => [
            'in' => 'Kies de taal van de roman uit de aangeboden talen',
        ],
    ],
    'chapter' => [
        'parent' => [
            'required' => 'Het hoofdstuk dat je wilt voortzetten is verplicht',
            'exists' => 'Het hoofdstuk dat je wilt voortzetten is niet gevonden',
        ],
        'title' => [
            'required' => 'De titel van het hoofdstuk is verplicht',
            'min' => 'De titel moet minstens :min tekens bevatten',
        ],
        'content' => [
            'required' => 'De tekst van het hoofdstuk is verplicht',
            'max' => 'De tekst van het hoofdstuk mag niet meer dan :max tekens bevatten',
        ],
        'summary' => [
            'required' => 'De samenvatting van het hoofdstuk is verplicht',
            'max' => 'De samenvatting mag niet meer dan :max tekens bevatten',
        ],
        'correction' => [
            'too_many' => 'Te veel gewijzigde woorden: een correctie mag het verhaal niet veranderen, alleen verbeteren',
        ],
    ],
    'report' => [
        'reason' => [
            'required' => 'De reden van de melding is verplicht',
            'enum' => 'De geselecteerde reden is ongeldig',
        ],
        'description' => [
            'max' => 'De beschrijving mag niet meer dan :max tekens bevatten',
        ],
    ],
    'cover' => [
        'image' => [
            'required' => 'Kies een afbeelding',
            'mimes' => 'De afbeelding moet in JPG-, PNG- of WebP-formaat zijn',
            'max' => 'De afbeelding mag niet groter zijn dan :max kB',
            'dimensions' => 'De afbeelding moet tussen 800 × 450 en 6000 × 4000 pixels groot zijn',
            'landscape' => 'De afbeelding moet liggend zijn (breder dan hoog)',
        ],
    ],
    'moderation' => [
        'resolution' => [
            'required' => 'Kies een beslissing',
            'enum' => 'Deze beslissing is niet mogelijk voor deze inhoud',
        ],
        'content' => [
            'required' => 'De gecensureerde tekst is verplicht',
            'altered' => 'De gecensureerde tekst mag alleen passages weglaten, zonder er toe te voegen of te wijzigen',
            'nothing_removed' => 'Selecteer minstens één passage om te verwijderen',
        ],
        'sanction' => [
            'prohibited_for_dismissed_user' => 'Een afgewezen melding kan niet gepaard gaan met een sanctie',
            'type' => [
                'required' => 'Het type sanctie is verplicht',
                'required_for_sanctioned_user' => 'Kies de sanctie die op dit account moet worden toegepast',
                'required_for_hidden_comment' => 'Een reactie verbergen leidt minstens tot een waarschuwing voor de auteur ervan',
                'required_for_hidden_cover' => 'Een cover verbergen leidt minstens tot een waarschuwing voor de auteur ervan',
                'enum' => 'Het type sanctie is ongeldig',
            ],
            'days' => [
                'integer' => 'De duur moet een aantal dagen zijn',
                'min' => 'De duur moet minstens :min dag zijn',
                'max' => 'De duur mag niet meer dan :max dagen zijn',
            ],
            'reason' => [
                'required' => 'Geef de reden van de sanctie op',
                'max' => 'De reden mag niet meer dan :max tekens bevatten',
            ],
        ],
    ],
    'metrics_filter' => [
        'days' => [
            'integer' => 'De periode moet een aantal dagen zijn',
            'min' => 'De periode moet minstens :min dag duren',
            'max' => 'De periode mag niet meer dan :max dagen zijn',
        ],
    ],
    'report_filter' => [
        'status' => [
            'enum' => 'De geselecteerde status is ongeldig',
        ],
    ],
    'novel_filter' => [
        'search' => [
            'string' => 'De zoekopdracht moet een tekst zijn',
        ],
        'genre_id' => [
            'integer' => 'Het genre moet een numerieke ID zijn',
        ],
        'language' => [
            'in' => 'Deze taal wordt niet aangeboden',
        ],
    ],
    'draft_filter' => [
        'parent_id' => [
            'integer' => 'Het bovenliggende hoofdstuk moet een numerieke ID zijn',
        ],
        'is_root' => [
            'boolean' => 'De filter "beginhoofdstuk" moet waar of onwaar zijn',
        ],
    ],
    'tree_filter' => [
        'from' => [
            'integer' => 'Het starthoofdstuk moet een numerieke ID zijn',
        ],
    ],
    'chapter_read' => [
        'session_key' => [
            'required' => 'De sessiesleutel voor het lezen is verplicht',
            'uuid' => 'De sessiesleutel voor het lezen is ongeldig',
        ],
    ],
    'comment' => [
        'content' => [
            'required' => 'De reactie mag niet leeg zijn',
            'string' => 'De reactie moet een tekst zijn',
            'max' => 'De reactie mag niet meer dan :max tekens bevatten',
        ],
        'is_spoiler' => [
            'boolean' => 'De spoileraanduiding moet waar of onwaar zijn',
        ],
        'mentioned_user_id' => [
            'integer' => 'De vermelde lezer is ongeldig',
        ],
    ],
];
