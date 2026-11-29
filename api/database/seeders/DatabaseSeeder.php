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
                'content' => '<p>Dungeons &amp; Dragons is a role-playing game you play with a group, at a table or over voice chat. One player is the Dungeon Master. They describe the world, play the people and monsters the party meets, and rule on whatever the rules leave open. The others each play a character:</p>'
                    .'<ul><li>a wizard</li><li>a fighter</li><li>a rogue</li><li>a cleric</li><li>a combination that appears in no rulebook</li></ul>'
                    .'<h2>A session</h2>'
                    .'<p>A session is a conversation. The Dungeon Master sets up a situation, the players say what their characters do, and a die decides whether a risky action succeeds.</p>'
                    .'<blockquote><p>A twenty on the twenty-sided die feels like a small victory in the room. A one becomes the story the group is still telling weeks later.</p></blockquote>'
                    .'<h2>Since 1974</h2>'
                    .'<p>The game was published in 1974, designed by Gary Gygax and Dave Arneson. It has been rewritten several times since. The fifth edition, from 2014, made the rules more approachable without losing the shared adventure. A revised version of those rules came out in 2024. The core stayed the same: a group invents a story together, and the dice keep that story unpredictable.</p>'
                    .'<h2>Off the board</h2>'
                    .'<p>What sets Dungeons &amp; Dragons apart from a board game is that the world does not fit on the board. A player can kick in a door, bribe a guard, or ask a dragon an impossible question. The Dungeon Master has to do something with that. Because of that, no two campaigns are the same, even when they use the same adventure book.</p>',
            ],
            [
                'title' => 'Skyrim and the urge to walk into one more cave',
                'content' => '<h2>The map</h2>'
                    .'<p>The Elder Scrolls V: Skyrim came out in November 2011 and has since been released again on almost every platform with a controller or a keyboard. The map is the province of Skyrim in Tamriel: mountains, tundra, Imperial forts, and villages that look small at first glance. Follow a path and there is almost always a cave, a ruin, or a shrine you had not seen yet.</p>'
                    .'<h2>The story</h2>'
                    .'<p>You play the Dragonborn, someone who can use the language of dragons as magic. The main story is about Alduin, the dragon who wants to devour the world, and about the civil war between the Imperials and the Stormcloaks. Many players leave those stories behind as soon as they see a side path. A note in a cupboard leads to a witch, an assassin, or a Daedric prince.</p>'
                    .'<blockquote><p>Skyrim is a game you plan ahead of time and then ignore.</p></blockquote>'
                    .'<p>Combat is simple. You swing, block, loose an arrow, or cast a spell. The depth is in how you build your character.</p>'
                    .'<ul><li>A sneak archer who is never seen</li><li>someone in heavy armor with a battleaxe</li><li>a mage who fills the room with fire and then nearly falls over</li></ul>'
                    .'<h2>Mods</h2>'
                    .'<p>The modding community keeps the game alive. On PC, players replace textures, add quests, rewrite the magic, or make the world look like something else. The 2016 Special Edition made the game fit newer systems. The 2021 Anniversary Edition laid Creation Club content on top of that. The unofficial patches and quest mods explain why, after all these years, people still start a new character.</p>',
            ],
            [
                'title' => 'Terra Mystica, where terrain is the economy',
                'content' => '<p>Terra Mystica is a board game by Jens Drögemüller and Helge Ostertag, published by Feuerland Spiele in 2012. Two to five players each lead a faction on a map with seven types of terrain. Each faction is at home on only one kind of land. To build anywhere else, you terraform that land first. The farther the terrain sits from your home type on the transformation cycle, the more spades it costs.</p>'
                    .'<h2>A round</h2>'
                    .'<p>A round starts with income from your buildings. Then each player takes one action in turn:</p>'
                    .'<ol><li>terraform and build a dwelling</li><li>upgrade a building</li><li>advance shipping</li><li>send a priest to a cult track</li><li>take a power action</li></ol>'
                    .'<p>When you pass, you stop for that round and choose one of the bonus tiles still on the table. Passing earlier means more tiles to choose from. After six rounds, the four cult tracks award victory points based on how far you have advanced. The board looks busy, but after two rounds your hand knows where it is going.</p>'
                    .'<h2>Indirect interaction</h2>'
                    .'<p>The interaction is indirect. You do not build on each other\'s buildings. You do get in each other\'s way through the land you occupy, the bonus tiles someone else takes first, and the spaces on the cult tracks.</p>'
                    .'<blockquote><p>Adjacent buildings grant power, so neighbors are useful, as long as they do not take the terrain you needed.</p></blockquote>'
                    .'<p>Each round also has its own scoring tile. One round rewards founding a town, the next rewards terraforming or building a particular structure.</p>'
                    .'<h2>Factions</h2>'
                    .'<p>No two factions play the same. The fourteen factions differ in cost, range, and in what their stronghold provides. An opening that works for the witches does not work for the giants or the darklings. That is why the game stays interesting for the same group for years: you pick another faction, and the economy you knew by heart last time starts over.</p>',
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
            'content' => '<p>The analytical engine was a design, not a machine that was finished in its author\'s lifetime. <em>Charles Babbage</em> drew it as a general-purpose calculator: a store for numbers, a mill for arithmetic, and a way to feed instructions on punched cards. What <em>Ada Lovelace</em> added, in her notes on <em>Luigi Menabrea</em>\'s description of the engine, was a reading of what those cards could mean.</p>'
                .'<h2>Bernoulli numbers</h2>'
                .'<p>She worked through a method for computing Bernoulli numbers and showed the steps the engine would take. The notes also argue that the engine could operate on things other than quantity, as long as those things could be expressed in symbols the mill could combine.</p>'
                .'<blockquote><p>A machine that only tabulates is a calculator. A machine that follows a composed sequence of operations is something else.</p></blockquote>'
                .'<p>The engine was never built as drawn. The notes remain the part that travels: a precise account of a program, written before there was hardware to run it, and a claim about what a machine of that kind could be asked to do.</p>',
        ]);

        $notes->forceFill([
            'created_at' => '2024-03-04 12:00:00',
            'updated_at' => '2024-03-04 12:00:00',
        ])->save();
    }
}
