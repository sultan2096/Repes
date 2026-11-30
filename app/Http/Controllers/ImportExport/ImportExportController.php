<?php

namespace App\Http\Controllers\ImportExport;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class ImportExportController extends Controller
{
    public function index() { return view('import_export.index'); }

    public function exportActivities()
    {
        AuditLogger::record('export.activities');
        return response()->streamDownload(function () {
            $out=fopen('php://output','w');
            fputcsv($out,['ptba_id','resultat_id','titre','debut','fin','budget','statut','taux']);
            Activite::with('avancements')->chunk(500,function($rows)use($out){foreach($rows as $a)fputcsv($out,[$a->ptba_id,$a->resultat_id,$a->title,$a->start_date?->format('Y-m-d'),$a->end_date?->format('Y-m-d'),$a->budget,$a->status,$a->currentRate()]);});
            fclose($out);
        },'activites-repes.csv',['Content-Type'=>'text/csv']);
    }

    public function importActivities(Request $request)
    {
        $request->validate(['file'=>['required','file','mimes:csv,txt','max:2048']]);
        abort_unless($request->user()->hasPermission('imports.manage'),403);
        $count=0;$errors=[];
        if(($handle=fopen($request->file('file')->getRealPath(),'r'))!==false){
            fgetcsv($handle);
            while(($row=fgetcsv($handle))!==false){
                try{
                    [$ptbaId,$resultatId,$title,$start,$end,$budget]=$row;
                    if(!Ptba::whereKey($ptbaId)->exists()||!Resultat::whereKey($resultatId)->exists())throw new \RuntimeException('Référence introuvable');
                    Activite::create(['ptba_id'=>$ptbaId,'resultat_id'=>$resultatId,'title'=>$title,'start_date'=>$start,'end_date'=>$end,'budget'=>(float)$budget,'owner_id'=>$request->user()->id,'status'=>'planned']);
                    $count++;
                }catch(\Throwable $e){$errors[]=$e->getMessage();}
            }
            fclose($handle);
        }
        AuditLogger::record('import.activities',null,['imported'=>$count,'errors'=>count($errors)],$request->user()->id);
        return back()->with('status',"$count activité(s) importée(s), ".count($errors).' erreur(s).');
    }
}
