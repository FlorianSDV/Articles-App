<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $articles = $user->articles()->createMany([
            [
                'title' => 'Dungeons & Dragons at the table',
                'content' => <<<'TEXT'
Dungeons & Dragons is a role-playing game you play with a group, at a table or over voice chat. One player is the Dungeon Master. They describe the world, play the people and monsters the party meets, and rule on whatever the rules leave open. The others each play a character: a wizard, a fighter, a rogue, a cleric, or a combination that appears in no rulebook.

A session is a conversation. The Dungeon Master sets up a situation, the players say what their characters do, and a die decides whether a risky action succeeds. A twenty on the twenty-sided die feels like a small victory in the room. A one becomes the story the group is still telling weeks later.

The game was published in 1974, designed by Gary Gygax and Dave Arneson. It has been rewritten several times since. The fifth edition, from 2014, made the rules more approachable without losing the shared adventure. A revised version of those rules came out in 2024. The core stayed the same: a group invents a story together, and the dice keep that story unpredictable.

What sets Dungeons & Dragons apart from a board game is that the world does not fit on the board. A player can kick in a door, bribe a guard, or ask a dragon an impossible question. The Dungeon Master has to do something with that. Because of that, no two campaigns are the same, even when they use the same adventure book.
TEXT,
            ],
            [
                'title' => 'Skyrim and the urge to walk into one more cave',
                'content' => <<<'TEXT'
The Elder Scrolls V: Skyrim came out in November 2011 and has since been released again on almost every platform with a controller or a keyboard. The map is the province of Skyrim in Tamriel: mountains, tundra, Imperial forts, and villages that look small at first glance. Follow a path and there is almost always a cave, a ruin, or a shrine you had not seen yet.

You play the Dragonborn, someone who can use the language of dragons as magic. The main story is about Alduin, the dragon who wants to devour the world, and about the civil war between the Imperials and the Stormcloaks. Many players leave those stories behind as soon as they see a side path. A note in a cupboard leads to a witch, an assassin, or a Daedric prince. Skyrim is a game you plan ahead of time and then ignore.

Combat is simple. You swing, block, loose an arrow, or cast a spell. The depth is in how you build your character. A sneak archer who is never seen is playing a different game from someone in heavy armor with a battleaxe, or from a mage who fills the room with fire and then nearly falls over.

The modding community keeps the game alive. On PC, players replace textures, add quests, rewrite the magic, or make the world look like something else. The 2016 Special Edition made the game fit newer systems. The 2021 Anniversary Edition laid Creation Club content on top of that. The unofficial patches and quest mods explain why, after all these years, people still start a new character.
TEXT,
            ],
            [
                'title' => 'Terra Mystica, where terrain is the economy',
                'content' => <<<'TEXT'
Terra Mystica is a board game by Jens Drögemüller and Helge Ostertag, published by Feuerland Spiele in 2012. Two to five players each lead a faction on a map with seven types of terrain. Each faction is at home on only one kind of land. To build anywhere else, you terraform that land first. The farther the terrain sits from your home type on the transformation cycle, the more spades it costs.

A round starts with income from your buildings. Then each player takes one action in turn: terraform and build a dwelling, upgrade a building, advance shipping, send a priest to a cult track, or take a power action. When you pass, you stop for that round and choose one of the bonus tiles still on the table. Passing earlier means more tiles to choose from. After six rounds, the four cult tracks award victory points based on how far you have advanced. The board looks busy, but after two rounds your hand knows where it is going.

The interaction is indirect. You do not build on each other's buildings. You do get in each other's way through the land you occupy, the bonus tiles someone else takes first, and the spaces on the cult tracks. Adjacent buildings grant power, so neighbors are useful, as long as they do not take the terrain you needed. Each round also has its own scoring tile. One round rewards founding a town, the next rewards terraforming or building a particular structure.

No two factions play the same. The fourteen factions differ in cost, range, and in what their stronghold provides. An opening that works for the witches does not work for the giants or the darklings. That is why the game stays interesting for the same group for years: you pick another faction, and the economy you knew by heart last time starts over.
TEXT,
            ],
        ]);

        foreach (
            [
                '2026-11-01 12:00:00',
                '2026-11-02 12:00:00',
                '2026-11-03 12:00:00',
            ] as $index => $writtenAt
        ) {
            $articles[$index]->forceFill([
                'created_at' => $writtenAt,
                'updated_at' => $writtenAt,
            ])->save();
        }

        $ada = User::factory()->create([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $notes = $ada->articles()->create([
            'title' => 'Notes on the analytical engine',
            'content' => <<<'TEXT'
The analytical engine was a design, not a machine that was finished in its author's lifetime. Charles Babbage drew it as a general-purpose calculator: a store for numbers, a mill for arithmetic, and a way to feed instructions on punched cards. What Ada Lovelace added, in her notes on Luigi Menabrea's description of the engine, was a reading of what those cards could mean.

She worked through a method for computing Bernoulli numbers and showed the steps the engine would take. The notes also argue that the engine could operate on things other than quantity, as long as those things could be expressed in symbols the mill could combine. A machine that only tabulates is a calculator. A machine that follows a composed sequence of operations is something else.

The engine was never built as drawn. The notes remain the part that travels: a precise account of a program, written before there was hardware to run it, and a claim about what a machine of that kind could be asked to do.
TEXT,
        ]);

        $notes->forceFill([
            'created_at' => '2024-03-04 12:00:00',
            'updated_at' => '2024-03-04 12:00:00',
        ])->save();
    }
}
