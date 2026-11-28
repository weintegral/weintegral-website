<?php

namespace App\Http\Controllers;

use App\Services\ContactInfo;
use App\Services\SiteContent;
use Illuminate\View\View;

class ServiceController extends Controller
{
    private array $basicContactData;

    public function __construct(ContactInfo $contactInfo, private SiteContent $content)
    {
        $this->basicContactData = [
            'email' => $contactInfo->getAdminEmailId(),
            'phone' => $contactInfo->getPhoneNumber(),
            'address' => $contactInfo->getCorporateAddress()
        ];
    }

    public function aiAgentsAction(): View
    {
        return view('services/ai-agents', $this->dataFor('ai-agents'));
    }

    public function appDevelopmentAction(): View
    {
        return view('services/show', $this->dataFor('app-development'));
    }

    public function appSupportAction(): View
    {
        return view('services/show', $this->dataFor('app-support'));
    }

    public function testingAction(): View
    {
        return view('services/show', $this->dataFor('testing'));
    }

    public function devopsAction(): View
    {
        return view('services/show', $this->dataFor('devops'));
    }

    public function staffingAction(): View
    {
        return view('services/show', $this->dataFor('staffing'));
    }

    private function dataFor(string $slug): array
    {
        return $this->basicContactData + ['service' => $this->content->service($slug)];
    }
}
