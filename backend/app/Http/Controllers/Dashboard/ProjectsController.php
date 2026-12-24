<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\SourceTypeEnum;
use App\Enums\StatusEnum;
use App\Enums\TypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\CreateProjectFeedRequest;
use App\Http\Requests\Projects\CreateProjectRequest;
use App\Http\Resources\Project\MiniProjectResource;
use App\Http\Resources\Project\ProjectFeedMainResouce;
use App\Http\Resources\Project\ProjectMainResouce;
use App\Models\Project;
use App\Services\Dashboard\ProjectService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;

#[Group('Проекты')]
class ProjectsController extends Controller
{

    public function __construct(public ProjectService $projectService)
    {
    }
    public function main()
    {

    }

    public function projects()
    {

    }
    public function getProject(Request $request, Project $project): ProjectMainResouce
    {
 

        $project->load(['feeds', 'rule']);

        return ProjectMainResouce::make($project);
    }
    public function editProject()
    {

    }

    /**
     * Создание проекта
     * @param CreateProjectRequest $request
     * @return MiniProjectResource
     */
    public function createProject(CreateProjectRequest $request): MiniProjectResource
    {
        $data = $request->validated();
        $sourceType = !empty($data['source_url']) ? SourceTypeEnum::Url : SourceTypeEnum::Upload;

        $project = $request->user()->projects()->create([
            'name' => $data['name'],
            'source_type' => $sourceType,
            'source_url' => $data['source_url'] ?? null,
            'status' => StatusEnum::Ready
        ]);

        return MiniProjectResource::make($project);
    }
    public function editProjectFeed(CreateProjectRequest $request)
    {

    }

    /**
     * Создание фида для проекта
     * @param CreateProjectFeedRequest $request
     * @return ProjectFeedMainResouce
     */
    public function createProjectFeed(CreateProjectFeedRequest $request) : ProjectFeedMainResouce
    {
        $data = $request->validated();
        $project = Project::findOrFail($data['project_id']);
 
        $projectFeed = $project->feeds()->create([
            'name' => $data['name'],
            'platform' => $data['platform'],
            'filter_rules' => $data['filter_rules'] ?? null,
            'pricing_rules' => $data['pricing_rules'] ?? null,
            'category_mapping' => $data['category_mapping'] ?? null,
            'platform_settings' => $data['platform_settings'] ?? null,
            'status' => StatusEnum::Ready,
        ]);

        return ProjectFeedMainResouce::make($projectFeed);
    }
}
