<?php

namespace App\Http\Controllers\ImportExport;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Indicateur;
use App\Models\Invitation;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Services\ImportService;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class ImportExportController extends Controller
{
    public function index() { return view('import_export.index'); }

    private static function csvSafe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    public function exportActivities()
    {
        AuditLogger::record('export.activities');
        return response()->streamDownload(function () {
            $out=fopen('php://output','w');
            fputcsv($out,['ptba_id','resultat_id','titre','debut','fin','budget','statut','taux']);
            Activite::with('avancements')->chunk(500,function($rows)use($out){foreach($rows as $a)fputcsv($out,array_map(self::csvSafe(...),[$a->ptba_id,$a->resultat_id,$a->title,$a->start_date?->format('Y-m-d'),$a->end_date?->format('Y-m-d'),$a->budget,$a->status,$a->currentRate()]));});
            fclose($out);
        },'activites-repes.csv',['Content-Type'=>'text/csv']);
    }

    public function importActivities(Request $request, ImportService $importService)
    {
        $request->validate(['file'=>['required','file','mimes:csv,txt,xlsx,xls','max:4096']]);
        abort_unless($request->user()->hasPermission('imports.manage'),403);
        $count=0;$errors=[];
        foreach ($importService->rows($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension()) as $row) {
            try{
                [$ptbaId,$resultatId,$title,$start,$end,$budget]=$row;
                if(!Ptba::whereKey($ptbaId)->exists()||!Resultat::whereKey($resultatId)->exists())throw new \RuntimeException('Référence introuvable');
                Activite::create(['ptba_id'=>$ptbaId,'resultat_id'=>$resultatId,'title'=>$title,'start_date'=>$start,'end_date'=>$end,'budget'=>(float)$budget,'owner_id'=>$request->user()->id,'status'=>'planned']);
                $count++;
            }catch(\Throwable $e){$errors[]=$e->getMessage();}
        }
        AuditLogger::record('import.activities',null,['imported'=>$count,'errors'=>count($errors)],$request->user()->id);
        return back()->with('status',"$count activité(s) importée(s), ".count($errors).' erreur(s).');
    }

    public function importIndicateurs(Request $request, ImportService $importService)
    {
        $request->validate(['file'=>['required','file','mimes:csv,txt,xlsx,xls','max:4096']]);
        abort_unless($request->user()->hasPermission('imports.manage'),403);
        $count=0;$errors=[];
        foreach ($importService->rows($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension()) as $row) {
            try{
                [$resultatId,$label,$unit,$target,$actual,$frequency] = array_pad($row, 6, null);
                if(!Resultat::whereKey($resultatId)->exists())throw new \RuntimeException('Résultat introuvable : '.$resultatId);
                Indicateur::updateOrCreate(
                    ['resultat_id'=>$resultatId,'label'=>$label],
                    ['unit'=>$unit,'target'=>(float)$target,'actual'=>(float)($actual ?? 0),'frequency'=>$frequency]
                );
                $count++;
            }catch(\Throwable $e){$errors[]=$e->getMessage();}
        }
        AuditLogger::record('import.indicateurs',null,['imported'=>$count,'errors'=>count($errors)],$request->user()->id);
        return back()->with('status',"$count indicateur(s) importé(s), ".count($errors).' erreur(s).');
    }

    public function importParlementaires(Request $request, ImportService $importService)
    {
        $request->validate(['file'=>['required','file','mimes:csv,txt,xlsx,xls','max:4096']]);
        abort_unless($request->user()->hasPermission('imports.manage'),403);
        $roleId = Role::where('code','parlementaire')->value('id');
        abort_unless($roleId, 422, 'Rôle parlementaire introuvable.');
        $count=0;$errors=[];
        foreach ($importService->rows($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension()) as $row) {
            try{
                [$email] = $row;
                $email = mb_strtolower(trim((string)$email));
                if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new \RuntimeException('Email invalide : '.$email);
                $exists = Invitation::where('email',$email)->whereNull('accepted_at')->where('expires_at','>',now())->exists()
                    || \App\Models\User::where('email',$email)->exists();
                if(!$exists){
                    Invitation::issue($email,$roleId,$request->user()->id);
                    $count++;
                }
            }catch(\Throwable $e){$errors[]=$e->getMessage();}
        }
        AuditLogger::record('import.parlementaires',null,['invited'=>$count,'errors'=>count($errors)],$request->user()->id);
        return back()->with('status',"$count invitation(s) parlementaire créée(s), ".count($errors).' erreur(s).');
    }
}
