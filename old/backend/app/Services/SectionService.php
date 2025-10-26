<?php

namespace App\Services;

use App\Models\Section;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class SectionService extends BaseService
{
    public function __construct(Section $model)
    {
        parent::__construct($model);
    }

    public function create(array $data): Section
    {
        $data['uuid'] = (string) Str::uuid();
        
        if (isset($data['section_image'])) {
            $data['section_image'] = $this->uploadImage($data['section_image']);
        }

        return parent::create($data);
    }

    public function update(Section $section, array $data): bool
    {
        if (isset($data['section_image'])) {
            // Delete old image if exists
            if ($section->section_image) {
                Storage::delete($section->section_image);
            }
            $data['section_image'] = $this->uploadImage($data['section_image']);
        }

        return parent::update($section, $data);
    }

    public function activate(Section $section): bool
    {
        return $section->activate();
    }

    public function deactivate(Section $section): bool
    {
        return $section->deactivate();
    }

    public function toggleDineIn(Section $section): bool
    {
        return $section->toggleDineIn();
    }

    public function updateSettings(Section $section, array $settings): bool
    {
        return $section->updateSettings($settings);
    }

    public function getActiveSections()
    {
        return $this->model->active()->get();
    }

    public function getSectionsByServiceType(string $type)
    {
        return $this->model->byServiceType($type)->get();
    }

    public function getSectionsByServiceTypeFlag(string $flag)
    {
        return $this->model->byServiceTypeFlag($flag)->get();
    }

    public function getDineInActiveSections()
    {
        return $this->model->dineInActive()->get();
    }

    protected function uploadImage($image)
    {
        $path = $image->store('sections', 'public');
        return $path;
    }

    public function delete(Section $section): bool
    {
        // Delete section image if exists
        if ($section->section_image) {
            Storage::delete($section->section_image);
        }

        return parent::delete($section);
    }
} 