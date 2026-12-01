<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\AuditLog;
use App\Models\Avancement;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\Event;
use App\Models\Expense;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\Indicateur;
use App\Models\Meeting;
use App\Models\Minute;
use App\Models\Post;
use App\Models\Programme;
use App\Models\Rapport;
use App\Models\SocialLink;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function data(?Programme $programme = null, ?User $user = null): array
    {
        $scope = Activite::with('avancements')
            ->when($programme, fn ($q) => $q->whereHas('ptba', fn ($x) => $x->where('programme_id', $programme->id)));
        if ($user && ! $user->hasPermission('activities.update_all')) {
            $scope->where('owner_id', $user->id);
        }
        $activities = $scope->get();

        $budget = (float) $activities->sum(fn ($a) => (float) $a->budget);
        $weighted = $activities->sum(fn ($a) => $a->currentRate() * (float) $a->budget);
        $byStatus = $activities->groupBy('status')->map->count();

        $consumedByActivity = Expense::whereIn('activite_id', $activities->pluck('id')->all() ?: [0])
            ->selectRaw('activite_id, sum(amount) as total')->groupBy('activite_id')->pluck('total', 'activite_id');

        return [
            'activities_total' => $activities->count(),
            'activities_late' => (int) ($byStatus[Activite::STATUS_LATE] ?? 0),
            'activities_completed' => (int) ($byStatus[Activite::STATUS_COMPLETED] ?? 0),
            'activities_in_validation' => (int) ($byStatus[Activite::STATUS_IN_VALIDATION] ?? 0),
            'global_rate' => $budget > 0 ? round($weighted / $budget, 2) : null,
            'budget_planned' => $budget,
            'budget_consumed' => (float) $consumedByActivity->sum(),
            'by_status' => $byStatus->all(),
            'budget_by_activity' => $activities->map(fn ($a) => [
                'title' => str()->limit($a->title, 30),
                'planned' => (float) $a->budget,
                'consumed' => (float) ($consumedByActivity[$a->id] ?? 0),
                'rate' => $a->currentRate(),
            ])->sortByDesc('planned')->take(8)->values()->all(),
            'validations_pending' => Avancement::where('status', 'pending')->count(),
            'upcoming_deadlines' => $activities->filter(fn ($a) => $a->end_date->between(now(), now()->addDays(30)))->sortBy('end_date')->take(8)->values(),
        ];
    }

    /** Données spécifiques au rôle — chaque profil a son propre tableau de bord métier. */
    public function dataForRole(User $user): array
    {
        $role = $user->role?->code ?? 'agent';
        $method = 'for' . str_replace(' ', '', ucwords(str_replace('_', ' ', $role)));
        if (! method_exists($this, $method)) {
            $method = 'forAgent';
        }
        return ['role' => $role] + $this->{$method}($user);
    }

    /* ---------- Super administrateur : vision globale plateforme ---------- */
    private function forSuperAdmin(User $user): array
    {
        return [
            'users_total' => User::count(),
            'users_active' => User::where('active', true)->count(),
            'users_2fa' => User::whereNotNull('two_factor_confirmed_at')->count(),
            'users_by_role' => User::join('roles', 'roles.id', '=', 'users.role_id')
                ->selectRaw('roles.label as label, count(*) as total')
                ->groupBy('roles.label')->pluck('total', 'label'),
            'audit_today' => AuditLog::whereDate('created_at', today())->count(),
            'audit_week' => AuditLog::where('created_at', '>=', now()->subDays(7))->count(),
            'audit_recent' => AuditLog::with('user')->latest()->limit(8)->get(),
            'documents_total' => Document::count(),
            'posts_total' => Post::count(),
        ];
    }

    /* ---------- Administrateur REPES : supervision opérationnelle ---------- */
    private function forAdminRepes(User $user): array
    {
        $activities = Activite::with('avancements')->get();
        $ptbas = \App\Models\Ptba::with('activites.avancements')->get();

        return [
            'users_total' => User::count(),
            'users_active' => User::where('active', true)->count(),
            'activites_total' => $activities->count(),
            'activites_late' => $activities->where('status', Activite::STATUS_LATE)->count(),
            'validations_pending' => Avancement::where('status', 'pending')->count(),
            'avancements_pending' => Avancement::with(['activite', 'author'])->where('status', 'pending')->latest()->limit(6)->get(),
            'par_ptba' => $ptbas->map(fn ($p) => [
                'title' => str()->limit($p->title ?? ('PTBA ' . $p->year), 40),
                'rate' => (int) round($p->activites->avg(fn ($a) => $a->currentRate()) ?? 0),
                'activities_count' => $p->activites->count(),
            ])->filter(fn ($p) => $p['activities_count'] > 0)->values(),
            'posts_published' => Post::where('status', 'published')->count(),
            'posts_draft' => Post::where('status', 'draft')->count(),
            'documents_total' => Document::count(),
            'meetings_month' => Meeting::where('starts_at', '>=', now()->startOfMonth())->count(),
            'reports_total' => Rapport::count(),
            'contact_unread' => ContactMessage::whereNull('read_at')->count(),
        ];
    }

    /* ---------- Coordonnateur : pilotage du programme ---------- */
    private function forCoordinateur(User $user): array
    {
        $activities = Activite::with('owner')->orderBy('start_date')->get();
        $min = $activities->min('start_date');
        $max = $activities->max('end_date');
        $span = $min && $max ? max(1, $min->diffInDays($max)) : 1;

        return [
            'validations_list' => Avancement::with(['activite', 'author'])->where('status', 'pending')->latest()->limit(8)->get(),
            'validations_pending' => Avancement::where('status', 'pending')->count(),
            'late_activities' => $activities->where('status', Activite::STATUS_LATE)->values(),
            'late_count' => $activities->where('status', Activite::STATUS_LATE)->count(),
            'deadlines' => $activities->filter(fn ($a) => $a->end_date && $a->end_date->between(now(), now()->addDays(30)))->sortBy('end_date')->values(),
            'timeline' => $activities->map(fn ($a) => [
                'title' => str()->limit($a->title, 40),
                'status' => $a->status,
                'rate' => $a->currentRate(),
                'left' => $a->start_date ? round($min->diffInDays($a->start_date) / $span * 100, 1) : 0,
                'width' => $a->start_date && $a->end_date ? max(2, round($a->start_date->diffInDays($a->end_date) / $span * 100, 1)) : 2,
            ])->values(),
            'timeline_bounds' => ['min' => $min, 'max' => $max],
            'by_status' => $activities->groupBy('status')->map->count()->all(),
            'total' => $activities->count(),
            'meetings_upcoming' => Meeting::where('starts_at', '>=', now())->orderBy('starts_at')->limit(4)->get(),
        ];
    }

    /* ---------- Suivi-évaluation : indicateurs et résultats ---------- */
    private function forSuiviEvaluation(User $user): array
    {
        $indicateurs = Indicateur::with('resultat')->get();
        $activities = Activite::all();

        return [
            'indicateurs' => $indicateurs->map(fn ($i) => [
                'label' => $i->label,
                'unit' => $i->unit,
                'target' => (float) $i->target,
                'actual' => (float) $i->actual,
                'baseline' => (float) ($i->baseline ?? 0),
                'rate' => (float) $i->target > 0 ? min(100, round((float) $i->actual / (float) $i->target * 100, 1)) : 0,
                'resultat' => $i->resultat?->label,
            ]),
            'indicateurs_total' => $indicateurs->count(),
            'indicateurs_atteints' => $indicateurs->filter(fn ($i) => (float) $i->target > 0 && (float) $i->actual >= (float) $i->target)->count(),
            'taux_execution' => $this->tauxExecution($activities),
            'by_status' => $activities->groupBy('status')->map->count()->all(),
            'rapports_recents' => Rapport::latest('generated_at')->limit(5)->get(),
            'activities_total' => $activities->count(),
        ];
    }

    /* ---------- RAF : situation budgétaire ---------- */
    private function forRespAdminFinancier(User $user): array
    {
        $activities = Activite::all();
        $consumed = Expense::selectRaw('activite_id, sum(amount) as total')->groupBy('activite_id')->pluck('total', 'activite_id');
        $planned = (float) $activities->sum(fn ($a) => (float) $a->budget);
        $spent = (float) $consumed->sum();

        $parActivite = $activities->map(fn ($a) => [
            'title' => str()->limit($a->title, 35),
            'planned' => (float) $a->budget,
            'consumed' => (float) ($consumed[$a->id] ?? 0),
            'ratio' => (float) $a->budget > 0 ? round((float) ($consumed[$a->id] ?? 0) / (float) $a->budget * 100, 1) : 0,
        ])->sortByDesc('ratio')->values();

        return [
            'budget_planned' => $planned,
            'budget_consumed' => $spent,
            'budget_remaining' => $planned - $spent,
            'budget_ratio' => $planned > 0 ? round($spent / $planned * 100, 1) : 0,
            'expenses_count' => Expense::count(),
            'expenses_month' => (float) Expense::where('spent_at', '>=', now()->startOfMonth())->sum('amount'),
            'expenses_recent' => Expense::with('activite')->latest('spent_at')->limit(6)->get(),
            'par_activite' => $parActivite,
            'alertes' => $parActivite->filter(fn ($a) => $a['planned'] > 0 && $a['ratio'] >= 80)->values(),
        ];
    }

    /* ---------- Communication : calendrier éditorial ---------- */
    private function forRespCommunication(User $user): array
    {
        return [
            'posts_published' => Post::where('status', 'published')->count(),
            'posts_draft' => Post::where('status', 'draft')->count(),
            'posts_recent' => Post::latest('published_at')->limit(5)->get(),
            'events_upcoming' => Event::where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get(),
            'events_count' => Event::where('starts_at', '>=', now())->count(),
            'gallery_count' => GalleryItem::where('is_published', true)->count(),
            'hero_count' => HeroSlide::where('active', true)->count(),
            'social_active' => SocialLink::where('active', true)->count(),
            'social_total' => SocialLink::count(),
            'contact_unread' => ContactMessage::whereNull('read_at')->count(),
            'contact_recent' => ContactMessage::latest()->limit(4)->get(),
            'documents_public' => Document::where('visibility', 'public')->count(),
        ];
    }

    /* ---------- Agent de projet : espace personnel ---------- */
    private function forAgent(User $user): array
    {
        $activities = Activite::where('owner_id', $user->id)->with('avancements')->get();

        return [
            'mes_activites' => $activities->sortBy('end_date')->values(),
            'total' => $activities->count(),
            'en_retard' => $activities->where('status', Activite::STATUS_LATE)->count(),
            'terminees' => $activities->where('status', Activite::STATUS_COMPLETED)->count(),
            'avancements_pending' => Avancement::with('activite')->whereHas('activite', fn ($q) => $q->where('owner_id', $user->id))->where('status', 'pending')->latest()->limit(5)->get(),
            'avancements_rejected' => Avancement::with('activite')->whereHas('activite', fn ($q) => $q->where('owner_id', $user->id))->where('status', 'rejected')->latest()->limit(5)->get(),
            'mes_documents' => Document::where('uploaded_by', $user->id)->latest()->limit(5)->get(),
            'mes_reunions' => Meeting::whereHas('participants', fn ($q) => $q->where('user_id', $user->id))->where('starts_at', '>=', now())->orderBy('starts_at')->limit(4)->get(),
            'echeances' => $activities->filter(fn ($a) => $a->end_date && $a->end_date->between(now(), now()->addDays(30)))->sortBy('end_date')->values(),
        ];
    }

    /* ---------- Parlementaire : espace parlementaire ---------- */
    private function forParlementaire(User $user): array
    {
        return [
            'docs_parlementaires' => Document::where('visibility', 'parliamentary')->where('status', 'published')->latest()->limit(8)->get(),
            'docs_count' => Document::where('visibility', 'parliamentary')->where('status', 'published')->count(),
            'minutes_validees' => Minute::with('meeting')->where('status', 'approved')->latest('approved_at')->limit(5)->get(),
            'rapports' => Rapport::latest('generated_at')->limit(5)->get(),
            'docs_publics' => Document::where('visibility', 'public')->where('status', 'published')->latest()->limit(4)->get(),
        ];
    }

    /* ---------- Partenaire technique : consultation et contribution ---------- */
    private function forPartenaire(User $user): array
    {
        $partner = \App\Models\Partner::where('email', $user->email)->first();

        return [
            'docs_accessibles' => Document::where('visibility', 'public')->where('status', 'published')->latest()->limit(6)->get(),
            'docs_count' => Document::where('visibility', 'public')->where('status', 'published')->count(),
            'mes_documents' => Document::where('uploaded_by', $user->id)->latest()->limit(5)->get(),
            'mes_contributions' => \App\Models\Contribution::where('user_id', $user->id)->latest()->limit(5)->get(),
            'contributions_count' => \App\Models\Contribution::where('user_id', $user->id)->count(),
            'mes_reunions' => Meeting::whereHas('participants', fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->where('starts_at', '>=', now())->orderBy('starts_at')->limit(4)->get(),
            'rapports' => Rapport::latest('generated_at')->limit(4)->get(),
            'activites_en_cours' => Activite::where('status', Activite::STATUS_IN_PROGRESS)->count(),
            'activites_total' => Activite::count(),
        ];
    }

    private function tauxExecution($activities): array
    {
        $total = $activities->count();
        if ($total === 0) {
            return ['rate' => 0, 'completed' => 0, 'total' => 0];
        }
        $completed = $activities->where('status', Activite::STATUS_COMPLETED)->count();
        return ['rate' => round($completed / $total * 100, 1), 'completed' => $completed, 'total' => $total];
    }

    public function roleView(User $user): string
    {
        if ($user->hasPermission('budget.manage') && ! $user->hasPermission('activities.update_all')) {
            return 'finance';
        }
        if ($user->hasPermission('advancements.validate') || $user->hasPermission('activities.update_all')) {
            return 'coordination';
        }
        if ($user->hasPermission('parliamentary.access') && ! $user->hasPermission('activities.read')) {
            return 'parliament';
        }

        return 'agent';
    }
}
