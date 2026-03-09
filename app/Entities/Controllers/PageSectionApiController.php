<?php

namespace BookStack\Entities\Controllers;

use BookStack\Entities\Queries\PageQueries;
use BookStack\Entities\Repos\PageRepo;
use BookStack\Entities\Tools\Markdown\MarkdownToHtml;
use BookStack\Entities\Tools\PageSections;
use BookStack\Http\ApiController;
use BookStack\Permissions\Permission;
use Illuminate\Http\Request;

class PageSectionApiController extends ApiController
{
    protected array $rules = [
        'update' => [
            'html'     => ['required_without:markdown', 'prohibits:markdown', 'string'],
            'markdown' => ['required_without:html', 'prohibits:html', 'string'],
        ],
    ];

    public function __construct(
        protected PageQueries $queries,
        protected PageRepo $pageRepo,
    ) {
    }

    /**
     * List the sections (headings) found in a page's content.
     */
    public function list(int $id)
    {
        $page = $this->queries->findVisibleByIdOrFail($id);
        $sections = (new PageSections($page->html ?? ''))->list();

        return response()->json($sections);
    }

    /**
     * Read the content of a specific section within a page,
     * identified by its heading bookmark ID.
     */
    public function read(int $id, string $sectionId)
    {
        $page = $this->queries->findVisibleByIdOrFail($id);
        $section = (new PageSections($page->html ?? ''))->read($sectionId);

        if ($section === null) {
            return $this->jsonError('Section not found', 404);
        }

        return response()->json($section);
    }

    /**
     * Update the content of a specific section within a page.
     * Provide either 'html' or 'markdown' content for the section.
     * This creates a new revision of the page.
     */
    public function update(Request $request, int $id, string $sectionId)
    {
        $this->validate($request, $this->rules['update']);

        $page = $this->queries->findVisibleByIdOrFail($id);
        $this->checkOwnablePermission(Permission::PageUpdate, $page);

        $inputHtml = $request->input('html');
        if ($request->has('markdown')) {
            $inputHtml = (new MarkdownToHtml($request->input('markdown')))->convert();
        }

        $pageSections = new PageSections($page->html ?? '');
        $updatedHtml = $pageSections->replace($sectionId, $inputHtml);

        if ($updatedHtml === null) {
            return $this->jsonError('Section not found', 404);
        }

        // Read the section from the pre-processed HTML to build the response,
        // since PageRepo::update() may change bookmark IDs via formatHtml.
        $section = (new PageSections($updatedHtml))->read($sectionId);

        $this->pageRepo->update($page, ['html' => $updatedHtml]);

        return response()->json($section);
    }

    /**
     * Delete a specific section from a page.
     * Removes the heading and all content until the next heading of the same or higher level.
     * This creates a new revision of the page.
     */
    public function delete(int $id, string $sectionId)
    {
        $page = $this->queries->findVisibleByIdOrFail($id);
        $this->checkOwnablePermission(Permission::PageUpdate, $page);

        $pageSections = new PageSections($page->html ?? '');
        $updatedHtml = $pageSections->delete($sectionId);

        if ($updatedHtml === null) {
            return $this->jsonError('Section not found', 404);
        }

        $this->pageRepo->update($page, ['html' => $updatedHtml]);

        return response('', 204);
    }
}
