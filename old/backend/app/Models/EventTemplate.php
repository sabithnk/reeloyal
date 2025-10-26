<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'category',
        'type',
        'duration',
        'capacity',
        'is_public',
        'created_by',
        'default_agenda',
        'default_materials',
        'default_settings',
        'best_practices',
        'usage_count',
        'last_used_at'
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'duration' => 'integer',
        'capacity' => 'integer',
        'default_agenda' => 'array',
        'default_materials' => 'array',
        'default_settings' => 'array',
        'usage_count' => 'integer',
        'last_used_at' => 'datetime'
    ];

    // Template Categories
    const CATEGORY_MEETING = 'meeting';
    const CATEGORY_WORKSHOP = 'workshop';
    const CATEGORY_CONFERENCE = 'conference';
    const CATEGORY_NETWORKING = 'networking';
    const CATEGORY_TRAINING = 'training';
    const CATEGORY_SEMINAR = 'seminar';
    const CATEGORY_PANEL = 'panel';
    const CATEGORY_ROUNDTABLE = 'roundtable';
    const CATEGORY_HACKATHON = 'hackathon';
    const CATEGORY_OTHER = 'other';

    // Template Types
    const TYPE_IN_PERSON = 'in_person';
    const TYPE_VIRTUAL = 'virtual';
    const TYPE_HYBRID = 'hybrid';

    // Relationships
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events()
    {
        return $this->hasMany(ChapterEvent::class, 'template_id');
    }

    public function tags()
    {
        return $this->belongsToMany(EventTag::class, 'template_tag');
    }

    // Scopes
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopePrivate($query)
    {
        return $query->where('is_public', false);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeMostUsed($query)
    {
        return $query->orderBy('usage_count', 'desc');
    }

    public function scopeRecentlyUsed($query)
    {
        return $query->orderBy('last_used_at', 'desc');
    }

    // Accessors & Mutators
    public function getDurationFormattedAttribute()
    {
        $hours = floor($this->duration / 60);
        $minutes = $this->duration % 60;

        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }

        return $minutes . 'm';
    }

    public function getIsCustomAttribute()
    {
        return $this->created_by !== null;
    }

    public function getDefaultAgendaItemsAttribute()
    {
        return collect($this->default_agenda)->map(function ($item) {
            return [
                'title' => $item['title'],
                'duration' => $item['duration'],
                'description' => $item['description'] ?? null,
                'type' => $item['type'] ?? 'session'
            ];
        });
    }

    public function getDefaultMaterialsListAttribute()
    {
        return collect($this->default_materials)->map(function ($material) {
            return [
                'name' => $material['name'],
                'type' => $material['type'],
                'required' => $material['required'] ?? false,
                'description' => $material['description'] ?? null
            ];
        });
    }

    // Methods
    public function makePublic()
    {
        $this->update(['is_public' => true]);
    }

    public function makePrivate()
    {
        $this->update(['is_public' => false]);
    }

    public function incrementUsage()
    {
        $this->increment('usage_count');
        $this->update(['last_used_at' => now()]);
    }

    public function addTag($tag_id)
    {
        return $this->tags()->attach($tag_id);
    }

    public function removeTag($tag_id)
    {
        return $this->tags()->detach($tag_id);
    }

    public function createEvent($data)
    {
        $event = $this->events()->create(array_merge($data, [
            'duration' => $this->duration,
            'capacity' => $this->capacity,
            'type' => $this->type,
            'agenda' => $this->default_agenda,
            'materials' => $this->default_materials,
            'settings' => $this->default_settings
        ]));

        $this->incrementUsage();

        return $event;
    }

    // Static Methods
    public static function getCategories()
    {
        return [
            self::CATEGORY_MEETING => 'Meeting',
            self::CATEGORY_WORKSHOP => 'Workshop',
            self::CATEGORY_CONFERENCE => 'Conference',
            self::CATEGORY_NETWORKING => 'Networking Event',
            self::CATEGORY_TRAINING => 'Training Session',
            self::CATEGORY_SEMINAR => 'Seminar',
            self::CATEGORY_PANEL => 'Panel Discussion',
            self::CATEGORY_ROUNDTABLE => 'Roundtable',
            self::CATEGORY_HACKATHON => 'Hackathon',
            self::CATEGORY_OTHER => 'Other'
        ];
    }

    public static function getTypes()
    {
        return [
            self::TYPE_IN_PERSON => 'In-Person',
            self::TYPE_VIRTUAL => 'Virtual',
            self::TYPE_HYBRID => 'Hybrid'
        ];
    }

    public static function getDefaultAgendaTemplate($category)
    {
        $templates = [
            self::CATEGORY_MEETING => [
                ['title' => 'Welcome & Introductions', 'duration' => 15, 'type' => 'session'],
                ['title' => 'Agenda Review', 'duration' => 10, 'type' => 'session'],
                ['title' => 'Main Discussion', 'duration' => 45, 'type' => 'session'],
                ['title' => 'Action Items & Next Steps', 'duration' => 20, 'type' => 'session']
            ],
            self::CATEGORY_WORKSHOP => [
                ['title' => 'Introduction & Objectives', 'duration' => 20, 'type' => 'session'],
                ['title' => 'Hands-on Activity', 'duration' => 90, 'type' => 'activity'],
                ['title' => 'Break', 'duration' => 15, 'type' => 'break'],
                ['title' => 'Group Discussion', 'duration' => 45, 'type' => 'session'],
                ['title' => 'Wrap-up & Feedback', 'duration' => 30, 'type' => 'session']
            ],
            // Add more category-specific templates as needed
        ];

        return $templates[$category] ?? [];
    }

    public static function getDefaultMaterialsTemplate($category)
    {
        $templates = [
            self::CATEGORY_MEETING => [
                ['name' => 'Agenda', 'type' => 'document', 'required' => true],
                ['name' => 'Meeting Minutes Template', 'type' => 'document', 'required' => true],
                ['name' => 'Presentation Slides', 'type' => 'presentation', 'required' => false]
            ],
            self::CATEGORY_WORKSHOP => [
                ['name' => 'Workshop Materials', 'type' => 'document', 'required' => true],
                ['name' => 'Handouts', 'type' => 'document', 'required' => true],
                ['name' => 'Exercise Sheets', 'type' => 'document', 'required' => true],
                ['name' => 'Presentation Slides', 'type' => 'presentation', 'required' => true]
            ],
            // Add more category-specific templates as needed
        ];

        return $templates[$category] ?? [];
    }
} 