<?php

namespace App\Services;

/**
 * Marketing copy shared across pages: services, use cases, FAQs, industries.
 *
 * Keep every claim factual. No client names, metrics or testimonials live
 * here until real ones are supplied (see PRODUCT.md, "Evidence on Hand").
 */
class SiteContent
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function services(): array
    {
        return [
            'ai-agents' => [
                'slug' => 'ai-agents',
                'href' => '/ai-agents',
                'icon' => 'bot',
                'name' => 'AI agents & workflows',
                'short' => 'Custom agents and automated workflows that read, decide and act inside the tools you already use.',
                'title' => 'AI agents and workflows, built around how your business actually runs.',
                'lede' => 'We find the repetitive, judgment-light work that eats your team\'s week, then build AI that does it: reading documents, answering routine questions, updating systems and handing exceptions to a person.',
                'includes' => [
                    ['Process discovery', 'We map the work as it really happens, estimate what automation is worth, and pick the first thing to build.'],
                    ['Workflow automation', 'Fixed, reliable sequences with an AI model doing the reading, sorting and drafting in the middle.'],
                    ['Autonomous agents', 'Agents that plan their own steps, use your tools through secure connections, and ask for help when unsure.'],
                    ['Integrations', 'Connections to email, CRMs, accounting, spreadsheets, databases and internal APIs.'],
                    ['Evaluation & guardrails', 'Test sets drawn from your real cases, approval steps, and limits on what an agent is allowed to do.'],
                    ['Monitoring & tuning', 'Accuracy, cost and usage tracked after launch, with adjustments as your business changes.'],
                ],
                'fit' => [
                    'Someone on your team spends hours a week copying information between systems.',
                    'Customers wait for answers that already exist in your documents.',
                    'You have tried an off-the-shelf AI tool and it did not fit how you work.',
                ],
            ],
            'app-development' => [
                'slug' => 'app-development',
                'href' => '/app-development',
                'icon' => 'code-xml',
                'name' => 'Application development',
                'short' => 'Web and mobile apps, internal tools and customer portals, built so your next developer can maintain them.',
                'title' => 'Web and mobile applications that fit the business, not the other way round.',
                'lede' => 'From a first internal tool to a customer-facing platform, we design, build and ship software your team can rely on, with AI features where they earn their place.',
                'includes' => [
                    ['Web applications', 'Customer portals, dashboards and line-of-business systems in PHP/Laravel, Node.js, Java and modern JavaScript.'],
                    ['Mobile apps', 'Cross-platform iOS and Android apps with React Native.'],
                    ['Internal tools', 'Admin panels and back-office tools that replace spreadsheets and email chains.'],
                    ['AI features in your product', 'Search, summarisation, drafting and assistants built into the software your customers already use.'],
                    ['Modernisation', 'Gradual rebuilds of ageing systems without stopping the business that depends on them.'],
                    ['Handover', 'Readable code, documentation and a walkthrough, so you are never locked in.'],
                ],
                'fit' => [
                    'You run part of the business on spreadsheets that have outgrown themselves.',
                    'You need a customer portal or app and have no in-house developers.',
                    'Your current system works, but nobody wants to touch it.',
                ],
            ],
            'testing' => [
                'slug' => 'testing',
                'href' => '/testing',
                'icon' => 'list-checks',
                'name' => 'Quality testing',
                'short' => 'Manual and automated testing, including evaluation suites that check AI output before customers see it.',
                'title' => 'Testing that catches problems before your customers do.',
                'lede' => 'Software quality assurance focused on release readiness: functional and regression testing, test automation, and evaluation of AI behaviour against real cases from your business.',
                'includes' => [
                    ['Functional & regression testing', 'Structured test plans that confirm each release does what it should and breaks nothing that worked.'],
                    ['Test automation', 'Automated suites wired into your release process so every change is checked the same way.'],
                    ['AI evaluation', 'Test sets that score an agent\'s answers and actions for accuracy, tone and safety before and after changes.'],
                    ['Performance testing', 'Load and response-time checks so the system holds up on your busiest day.'],
                ],
                'fit' => [
                    'Releases keep shipping with bugs your customers find first.',
                    'You are about to put an AI assistant in front of customers.',
                    'Testing happens by whoever has time, and it shows.',
                ],
            ],
            'app-support' => [
                'slug' => 'app-support',
                'href' => '/app-support',
                'icon' => 'wrench',
                'name' => 'Support & maintenance',
                'short' => 'Bug fixes, updates and small improvements for the software you already run, including systems we didn\'t build.',
                'title' => 'Ongoing support for the software your business depends on.',
                'lede' => 'We keep applications healthy after launch: fixing issues, applying updates, and making steady small improvements, whether we built the system or inherited it.',
                'includes' => [
                    ['Issue resolution', 'A clear way to report problems and a team that investigates and fixes them.'],
                    ['Updates & security patches', 'Frameworks, libraries and servers kept current so small risks do not become big ones.'],
                    ['Small improvements', 'A steady stream of the changes your team keeps asking for.'],
                    ['Agent upkeep', 'Prompt, model and integration updates that keep AI workflows accurate as your data changes.'],
                ],
                'fit' => [
                    'The developer who built your system has moved on.',
                    'Small fixes sit in a backlog for months.',
                    'You want someone accountable for keeping things running.',
                ],
            ],
            'devops' => [
                'slug' => 'devops',
                'href' => '/devops',
                'icon' => 'cloud-cog',
                'name' => 'DevOps & cloud',
                'short' => 'Deployment pipelines, cloud hosting, monitoring and cost control, including what your AI usage costs.',
                'title' => 'Reliable releases and cloud infrastructure you don\'t have to think about.',
                'lede' => 'We set up and run the plumbing behind your software on AWS, Microsoft Azure or Google Cloud: automated deployments, monitoring, backups and sensible costs.',
                'includes' => [
                    ['CI/CD pipelines', 'Automated build, test and deploy, so releases are routine rather than risky.'],
                    ['Cloud setup & migration', 'Hosting designed for your size and budget, and moves off ageing servers.'],
                    ['Monitoring & alerting', 'Know about problems before customers report them.'],
                    ['Cost control', 'Right-sized infrastructure and visibility into AI model and API spend.'],
                ],
                'fit' => [
                    'Deploying a change is a nervous, manual event.',
                    'Your cloud bill keeps growing and nobody knows why.',
                    'You have no backups you have actually tested.',
                ],
            ],
            'staffing' => [
                'slug' => 'staffing',
                'href' => '/staffing',
                'icon' => 'users',
                'name' => 'IT staffing',
                'short' => 'Vetted engineers who join your team for a single project or for the long term.',
                'title' => 'Experienced engineers who join your team when you need them.',
                'lede' => 'When you need hands rather than a whole project, we place developers, testers and DevOps engineers with your team, for a defined project or an ongoing role.',
                'includes' => [
                    ['Contract engineers', 'Developers, QA and DevOps specialists for a project or a busy season.'],
                    ['Long-term placements', 'Engineers who become part of your team for the long run.'],
                    ['AI-ready talent', 'Engineers who have built with language models, agents and modern data tooling.'],
                    ['Screening', 'Technical screening against your stack and the way your team works.'],
                ],
                'fit' => [
                    'You have a roadmap but not enough people to deliver it.',
                    'You need a specific skill for a few months, not forever.',
                    'Hiring is taking longer than the work can wait.',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function service(string $slug): array
    {
        return $this->services()[$slug];
    }

    /**
     * Interactive examples on the home and AI pages. Illustrative, not case studies.
     *
     * @return list<array<string, mixed>>
     */
    public function useCases(): array
    {
        return [
            [
                'id' => 'triage',
                'icon' => 'inbox',
                'title' => 'Inbox and request triage',
                'summary' => 'Sort incoming email and web-form requests, draft replies, and route everything else to the right person.',
                'today' => ['Someone reads every message in the shared inbox', 'Forwards it to whoever handles that topic', 'Retypes details into the CRM or ticket system', 'Urgent requests wait in the same queue as everything else'],
                'withAgent' => [['text' => 'Agent reads each message as it arrives and identifies the request'], ['text' => 'Logs the details in your CRM or ticketing tool'], ['text' => 'Drafts a reply for routine questions'], ['text' => 'Your team reviews drafts and handles anything unusual', 'human' => true]],
            ],
            [
                'id' => 'documents',
                'icon' => 'file-text',
                'title' => 'Document intake',
                'summary' => 'Pull the fields out of invoices, purchase orders, applications and contracts, and flag anything that doesn\'t match.',
                'today' => ['Download the attachment', 'Retype totals, dates and line items into another system', 'Check it against the order by eye', 'File the PDF somewhere sensible'],
                'withAgent' => [['text' => 'Agent extracts the fields from each document'], ['text' => 'Checks them against your orders or records'], ['text' => 'Enters clean records and files the original'], ['text' => 'Mismatches go to a person to approve or correct', 'human' => true]],
            ],
            [
                'id' => 'support',
                'icon' => 'message-square-text',
                'title' => 'Customer support assistant',
                'summary' => 'Answer common questions from your own policies and help docs at any hour, and escalate anything sensitive.',
                'today' => ['Customers email or call with the same questions', 'Staff look up answers in policies and past replies', 'After-hours questions wait until morning'],
                'withAgent' => [['text' => 'Assistant answers on your site or by email using only your approved content'], ['text' => 'Looks up order or account status where it has access'], ['text' => 'Hands complaints, refunds and edge cases to your team with context', 'human' => true]],
            ],
            [
                'id' => 'sales',
                'icon' => 'users-round',
                'title' => 'Sales follow-up',
                'summary' => 'Qualify new leads, log activity in your CRM, and draft follow-ups your team approves with one click.',
                'today' => ['Leads arrive from forms, email and calls', 'Some get logged, some get forgotten', 'Follow-ups depend on someone remembering'],
                'withAgent' => [['text' => 'Agent captures every lead and researches the company'], ['text' => 'Scores it against your criteria and logs it in the CRM'], ['text' => 'Drafts a tailored follow-up and schedules reminders'], ['text' => 'A salesperson approves and sends', 'human' => true]],
            ],
            [
                'id' => 'reporting',
                'icon' => 'chart-column',
                'title' => 'Reporting on autopilot',
                'summary' => 'Collect the numbers from spreadsheets and apps each week and send a plain-language summary of what changed.',
                'today' => ['Export data from three or four tools', 'Paste it into a spreadsheet and fix the formatting', 'Write up what changed for the weekly meeting'],
                'withAgent' => [['text' => 'Workflow pulls the data on schedule'], ['text' => 'Builds the report and highlights what moved and why it might have'], ['text' => 'Sends it to the right people before the meeting'], ['text' => 'Managers ask follow-up questions in plain English', 'human' => true]],
            ],
            [
                'id' => 'knowledge',
                'icon' => 'book-open',
                'title' => 'Internal knowledge assistant',
                'summary' => 'Let staff ask questions of your handbooks, SOPs and past projects instead of hunting through shared folders.',
                'today' => ['New staff interrupt senior staff with the same questions', 'Answers live in documents nobody can find', 'Procedures drift because nobody checks the SOP'],
                'withAgent' => [['text' => 'Assistant answers from your documents and links the source'], ['text' => 'Respects who is allowed to see what'], ['text' => 'Flags questions it cannot answer so the gap gets documented', 'human' => true]],
            ],
        ];
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    public function faqs(): array
    {
        return [
            ['q' => 'Do we need technical staff to work with you?', 'a' => 'No. We work directly with owners and operations leads and handle the technical side end to end. If you do have an IT person or developer, we will bring them in.'],
            ['q' => 'What is the difference between automation and an AI agent?', 'a' => 'Classic automation follows rules you define in advance. An AI agent can read unstructured input such as emails and PDFs, decide what to do, and use your tools to do it. Many good solutions mix both, and we will tell you when plain automation is the cheaper answer.'],
            ['q' => 'Which AI models do you use?', 'a' => 'We choose per job, from commercial providers or open models that can run privately, based on accuracy, cost and where your data is allowed to go. Systems are built so the model can be changed later.'],
            ['q' => 'What happens to our data?', 'a' => 'Each workflow only gets access to the data it needs, credentials stay in your accounts, and we choose providers and hosting that meet your privacy and compliance requirements. We agree all of this in writing during discovery.'],
            ['q' => 'What does a project cost?', 'a' => 'It depends on scope. Discovery ends with a written estimate, so you know the cost before any build starts and can stop there if it does not add up.'],
            ['q' => 'Can you work on software we already have?', 'a' => 'Yes. We add AI features to existing applications, connect agents to older systems, and take over maintenance of software someone else built.'],
        ];
    }

    /**
     * @return list<array{title: string, text: string}>
     */
    public function process(): array
    {
        return [
            ['title' => 'Discovery', 'text' => 'We sit with the people doing the work, map the process, and pick the one change with the clearest payoff. You get a written scope and estimate.'],
            ['title' => 'Prototype', 'text' => 'A working version running on your real data in a short, fixed timebox, so you can judge it before committing to a full build.'],
            ['title' => 'Build & integrate', 'text' => 'We connect it to your tools, add the approvals and guardrails you need, and test it against real cases from your business.'],
            ['title' => 'Run & improve', 'text' => 'We monitor accuracy and cost, tune it as your business changes, and support it for as long as you need us.'],
        ];
    }

    /**
     * @return list<array{icon: string, title: string, text: string}>
     */
    public function guardrails(): array
    {
        return [
            ['icon' => 'user-check', 'title' => 'People stay in charge', 'text' => 'Agents propose; your team approves anything that spends money, contacts a customer or changes records, until you decide otherwise.'],
            ['icon' => 'shield-check', 'title' => 'Your data, handled carefully', 'text' => 'Access is limited to what each workflow needs, and models and hosting are chosen to fit your privacy requirements.'],
            ['icon' => 'gauge', 'title' => 'Measured, not hyped', 'text' => 'We record a baseline first, such as hours spent, error rate and response time, so you can see exactly what changed.'],
            ['icon' => 'repeat', 'title' => 'No single-vendor bet', 'text' => 'Systems are built so the underlying AI model can be swapped as better or cheaper options appear.'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function industries(): array
    {
        return [
            [
                'icon' => 'shield',
                'name' => 'Insurance',
                'text' => 'Policy, claims and broker operations run on documents and email. That makes them a natural fit for agents that read, check and route.',
                'examples' => ['First notice of loss intake from email and forms', 'Extracting data from applications, ACORD forms and loss runs', 'Answering policyholder questions from policy wording', 'Renewal reminders and document chasing'],
            ],
            [
                'icon' => 'shopping-cart',
                'name' => 'Ecommerce',
                'text' => 'Online retailers juggle orders, suppliers and customer questions across several platforms at once.',
                'examples' => ['Order-status and returns assistant for customers', 'Product descriptions and catalogue clean-up at scale', 'Supplier invoice and purchase-order matching', 'Weekly sales and inventory summaries'],
            ],
            [
                'icon' => 'landmark',
                'name' => 'Banking & financial services',
                'text' => 'Financial teams need automation that is accurate, auditable and careful with sensitive data.',
                'examples' => ['Document collection and checks for onboarding', 'Reconciliation exceptions routed with context', 'Internal policy and procedure assistant', 'Reporting packs assembled from several systems'],
            ],
        ];
    }

    /**
     * Technologies named in our existing service descriptions.
     *
     * @return array<string, list<string>>
     */
    public function stack(): array
    {
        return [
            'AI' => ['Large language models', 'Retrieval over your documents', 'Agent tool use', 'Evaluation suites'],
            'Web & mobile' => ['PHP & Laravel', 'Node.js', 'Java', 'JavaScript', 'React', 'Angular', 'Vue.js', 'React Native'],
            'Cloud' => ['Amazon Web Services', 'Microsoft Azure', 'Google Cloud'],
        ];
    }
}
