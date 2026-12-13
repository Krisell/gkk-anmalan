<?php

namespace App;

use App\Models\AnnualMeeting;
use App\Models\MeetingMinutes;

/**
 * New minutes for an annual meeting, with the items the statutes set (3 kap 5 §). The first three items are written from
 * the voter count and the elected people; the rest are filled in here, with "…" where the meeting's decision goes.
 */
class AnnualMeetingMinutesTemplate
{
    public static function for(AnnualMeeting $meeting): MeetingMinutes
    {
        $previous = $meeting->year - 1;

        $item = fn (string $title, string ...$paragraphs) => [
            'title' => $title,
            'body' => collect($paragraphs)->map(fn ($paragraph) => '<p>'.e($paragraph).'</p>')->implode(''),
        ];

        $matters = collect($meeting->matters ?? [])->map(fn ($matter) => "{$matter}: …")->all();

        return new MeetingMinutes([
            'kind' => MeetingMinutes::ANNUAL,
            'meeting_type' => 'Årsmöte',
            'year' => $meeting->year,
            'number' => 1,
            'date' => $meeting->date->format('Y-m-d'),
            'start_time' => $meeting->time,
            'location' => $meeting->location,
            'attendees' => [],
            'items' => [
                $item('Fråga om mötet har utlysts på rätt sätt', $meeting->notice_published_at
                    ? "Kallelsen publicerades {$meeting->notice_published_at->format('Y-m-d')}. Beslut: …"
                    : 'Beslut: …'),
                $item('Fastställande av föredragningslista', 'Beslut: …'),
                $item('Styrelsens verksamhetsberättelse med årsbokslut', "Verksamhetsberättelsen och årsbokslutet för {$previous} presenterades. …"),
                $item('Revisorernas berättelse', "Revisorernas berättelse för {$previous} presenterades. …"),
                $item('Fråga om ansvarsfrihet för styrelsen', "Beslut om ansvarsfrihet för styrelsen för {$previous}: …"),
                $item('Fastställande av medlemsavgifter', 'Beslut: …'),
                $item('Fastställande av verksamhetsplan samt behandling av ekonomisk plan', "Beslut om verksamhetsplan och budget för {$meeting->year}: …"),
                $item('Behandling av styrelsens förslag och inkomna motioner', ...($matters ?: ['…'])),
                $item(
                    'Val',
                    'Ordförande för föreningen, 1 år: …',
                    'Ledamöter i styrelsen, 2 år: …',
                    'Suppleanter i styrelsen, 1 år: …',
                    'Revisor, 1 år: …',
                    'Revisorssuppleant, 1 år: …',
                    'Valberedning, 1 år (ordförande och ledamot): …',
                ),
                $item('Övriga frågor', '…'),
                $item('Mötets avslutande', 'Mötesordföranden avslutade mötet.'),
            ],
            'actions' => [],
            'other_business' => '',
        ]);
    }
}
