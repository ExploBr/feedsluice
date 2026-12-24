<?php

namespace App\Http\Resources\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectFeedMainResouce extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'project_id' => $this->project_id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'platform' => $this->platform,
            'is_active' => $this->is_active,
            'filter_rules' => $this->filter_rules,
            'pricing_rules' => $this->pricing_rules,
            'category_mapping' => $this->category_mapping,
            'platform_settings' => $this->platform_settings,
            'status' => $this->status,
            'output_file_path' => $this->output_file_path,
            'exported_items_count' => $this->exported_items_count,
            'last_generated_at' => $this->last_generated_at,
            'error_message' => $this->error_message,
        ];
    }
}
