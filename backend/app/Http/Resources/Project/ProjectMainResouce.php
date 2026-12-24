<?php

namespace App\Http\Resources\Project;

use App\Http\Resources\Projects\ProjectRuleResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectMainResouce extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user_id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'source_type' => $this->source_type,
            'source_url' => $this->source_url,
            'sync_interval_minutes' => $this->sync_interval_minutes,
            'next_sync_at' => $this->next_sync_at,
            'last_synced_at' => $this->last_synced_at,
            'status' => $this->status,
            'items_count' => $this->items_count,
            'feeds' => ProjectFeedMainResouce::collection($this->feeds),
            'rule' => ProjectRuleResource::collection($this->rule)
        ];
    }
}
