<?php
namespace Tests\Feature;

use App\Models\Indicator;
use App\Services\IndicatorData as Data;
use App\Services\IndicatorExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class IndicatorDataTest extends TestCase
{
    use RefreshDatabase;

    private function indicator(): Indicator
    {
        return Indicator::create(['name'=>'Contoh indikator','short'=>'TEST','category'=>'Sosial Lainnya','unit'=>'%','source'=>'Contoh','period'=>'Tahunan','spreadsheet_url'=>'https://example.org/data']);
    }
    public function test_draft_is_not_public_and_publication_is_a_snapshot(): void
    {
        $t = $this->indicator(); $r = Data::regions()[0];
        $s = DB::table('indicator_series')->insertGetId(['indicator_id'=>$t->id,'name'=>'Total','name_key'=>'total','color'=>'#2563EB','sort_order'=>0]);
        Data::writeCell($s,$r->id,2025,'12.000000');
        $service = new Data();
        $this->assertSame([], $service->publicPayload()['indicators']);
        $snapshot = Data::snapshot($t,2025); $snapshot['revision']=1;
        DB::table('indicator_publications')->insert(['indicator_id'=>$t->id,'year'=>2025,'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'published_at'=>now()]);
        Data::writeCell($s,$r->id,2025,'18.000000');
        $t->update(['name'=>'Nama draft']);
        $public = $service->publicPayload()['indicators'][0];
        $this->assertSame(12.0,$public['values'][2025][0][0]);
        $this->assertSame('Contoh indikator',$public['name']);
        $t->archived=true; $t->save();
        $this->assertSame([], $service->publicPayload()['indicators']);
    }
    public function test_excel_matches_series_names_not_column_positions(): void
    {
        $t = $this->indicator();
        $a = DB::table('indicator_series')->insertGetId(['indicator_id'=>$t->id,'name'=>'Laki-laki','name_key'=>'laki-laki','color'=>'#2563EB','sort_order'=>0]);
        $b = DB::table('indicator_series')->insertGetId(['indicator_id'=>$t->id,'name'=>'Perempuan','name_key'=>'perempuan','color'=>'#D97706','sort_order'=>1]);
        $book = new Spreadsheet(); $sheet = $book->getActiveSheet();
        $sheet->fromArray([['Tahun','Perempuan','Wilayah','Laki-laki']],null,'A1');
        foreach (Data::regions() as $i=>$r) $sheet->fromArray([[2025,20,$r->name,10]],null,'A'.($i+2));
        $path = tempnam(sys_get_temp_dir(),'sintesa');
        try {
            (new Xlsx($book))->save($path);
            $excel = new IndicatorExcel(); $preview = $excel->preview($t,$path);
            $this->assertSame([], $preview['new']);
            DB::transaction(fn () => $excel->apply($t,$preview));
            $row = Data::cells($t,2025)[Data::regions()[0]->id];
            $this->assertEquals(10,$row[$a]); $this->assertEquals(20,$row[$b]);
        } finally { $book->disconnectWorksheets(); @unlink($path); }
    }
    public function test_numeric_validation_rejects_percentage_above_100(): void
    {
        $this->assertSame('12.340000',Data::number('12,34','%','contoh'));
        $this->assertNull(Data::number('','%','contoh'));
        $this->expectException(ValidationException::class);
        Data::number('100,000001','%','contoh');
    }
}
