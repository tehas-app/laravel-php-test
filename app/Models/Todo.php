<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One line on the list. There are no accounts and no per-user lists: one list,
 * open to anyone who can reach the port, as in fu-todo.
 */
class Todo extends Model
{
    /** Titles cap here; the API, the form, and the column all agree on it. */
    public const MAX_TITLE_CHARS = 200;

    /** Nothing stops a client from adding rows forever, so neither the page
     * nor the API list grows with them. */
    public const LIST_LIMIT = 500;

    protected $fillable = ['title', 'done'];

    protected $casts = ['done' => 'boolean'];

    protected $attributes = ['done' => false];

    /** The list: unfinished before done, newest first. */
    public static function list(): Collection
    {
        return static::query()
            ->orderBy('done')
            ->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get();
    }

    /** Store one todo, or nothing at all when the title cleans down to nothing. */
    public static function add(string $raw): ?static
    {
        $title = static::cleanTitle($raw);

        return $title === null ? null : static::create(['title' => $title]);
    }

    /** Clear the finished lines and leave the rest. Returns how many went. */
    public static function clearCompleted(): int
    {
        return static::where('done', true)->delete();
    }

    /**
     * The single place a title is decided, so the API and the form cannot
     * drift. NULs go before the emptiness check: SQLite would cut the stored
     * title at one, so "\0" would land as "" and look saved.
     */
    public static function cleanTitle(string $raw): ?string
    {
        $title = trim(str_replace("\0", '', $raw));

        if (mb_strlen($title) > static::MAX_TITLE_CHARS) {
            $title = mb_substr($title, 0, static::MAX_TITLE_CHARS);
        }

        return $title === '' ? null : $title;
    }
}
