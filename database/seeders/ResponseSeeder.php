<?php

namespace Database\Seeders;

use App\Models\Response;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class ResponseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Ticket::query()->limit(30)->get() as $ticket) {
            Response::firstOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'user_id' => $ticket->user_id,
                    'content' => 'Sample response for local development.',
                    'files' => null,
                ]
            );
        }
    }
}
