<?php
namespace Tests\Feature\Upgrade;
use Tests\TestCase;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Form;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Livewire\Livewire;
use Livewire\Component;
use Morilog\Jalali\Jalalian;
use Morilog\Jalali\CalendarUtils;
use App\Support\PersianDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Filament\Tables\Columns\TextColumn;
use Filament\Infolists\Components\TextEntry;

class CalendarContractForm extends Component implements HasForms {
 use InteractsWithForms;
 public ?array $data=[];
 public array $saved=[];
 public function mount():void{$this->form->fill();}
 public function form(Form $form):Form{return $form->schema([
  DatePicker::make('day')->jalali()->displayFormat('Y/m/d')->format('Y-m-d')->minDate('2024-03-20')->maxDate('2025-03-20'),
  DateTimePicker::make('moment')->jalali()->timezone('Asia/Tehran')->format('Y-m-d H:i:s')->seconds(true),
  DatePicker::make('from')->jalali(), DatePicker::make('until')->jalali()->afterOrEqual('from'),
  DatePicker::make('locked')->jalali()->readOnly(),
 ])->statePath('data');}
 public function save():void{$this->saved=$this->form->getState();DB::table('assessment_calendar')->insert(['day'=>$this->saved['day'],'moment'=>$this->saved['moment']]);}
 public function render(){return '<form wire:submit="save">{{ $this->form }}</form>';}
}
final class JalaliCompatibilityTest extends TestCase {
 protected function setUp():void{parent::setUp();config(['app.timezone'=>'UTC']);date_default_timezone_set('UTC');app()->setLocale('fa');Schema::create('assessment_calendar',function(Blueprint $t){$t->id();$t->date('day')->nullable();$t->dateTime('moment')->nullable();});}
 public function test_golden_jalali_conversion_leap_and_month_year_boundaries():void{
  foreach([['1399/12/30','2021-03-20'],['1400/01/01','2021-03-21'],['1402/12/29','2024-03-19'],['1403/01/01','2024-03-20'],['1403/12/30','2025-03-20'],['1404/01/01','2025-03-21'],['1403/06/31','2024-09-21'],['1403/07/01','2024-09-22']]as[$j,$g]){
   $this->assertSame($g,PersianDate::toGregorianDate($j));$this->assertSame($j,Jalalian::fromDateTime($g)->format('Y/m/d'));
  }
  $this->assertTrue(CalendarUtils::checkDate(1403,12,30));$this->assertFalse(CalendarUtils::checkDate(1404,12,30));$this->assertFalse(CalendarUtils::checkDate(1403,7,31));
  $this->assertSame('2024-03-20',PersianDate::toGregorianDate('۱۴۰۳/۰۱/۰۱'));$this->assertSame('۱۴۰۳/۰۱/۰۱',PersianDate::date('2024-03-20'));$this->assertNull(PersianDate::date(null));$this->assertNull(PersianDate::toGregorianDate(''));
 }
 public function test_picker_saves_gregorian_database_reopens_and_converts_timezone():void{
  $x=Livewire::test(CalendarContractForm::class)->fillForm(['day'=>'2024-03-20 00:00:00','moment'=>'2024-03-20 00:15:30','from'=>null,'until'=>null])->call('save')->assertHasNoFormErrors();
  $this->assertSame('2024-03-20',$x->get('saved.day'));$this->assertSame('2024-03-19 20:45:30',$x->get('saved.moment'));
  $row=(array)DB::table('assessment_calendar')->first();$this->assertSame('2024-03-20',$row['day']);$this->assertSame('2024-03-19 20:45:30',$row['moment']);
  $x->instance()->form->fill(['day'=>$row['day'],'moment'=>$row['moment']]);
  $this->assertStringStartsWith('2024-03-20',$x->instance()->data['day']);$this->assertStringStartsWith('2024-03-20 00:15:30',$x->instance()->data['moment']);
 }
 public function test_null_and_empty_values_remain_null():void{
  $x=Livewire::test(CalendarContractForm::class)->fillForm(['day'=>null,'moment'=>null,'from'=>null,'until'=>null])->call('save')->assertHasNoFormErrors();
  $this->assertNull($x->get('saved.day'));$this->assertNull($x->get('saved.moment'));$this->assertNull(DB::table('assessment_calendar')->value('day'));
 }
 public function test_server_rejects_invalid_and_out_of_bound_gregorian_dates():void{
  foreach(['2024-03-19','2025-03-21','invalid','2024-02-31']as$value){
   $x=Livewire::test(CalendarContractForm::class)->fillForm(['day'=>$value])->call('save')->assertHasFormErrors(['day']);
  }
  $this->assertSame(0,DB::table('assessment_calendar')->count());
 }
 public function test_server_rejects_reversed_filter_dates():void{
  Livewire::test(CalendarContractForm::class)->fillForm(['from'=>'2024-03-21','until'=>'2024-03-20'])->call('save')->assertHasFormErrors(['until']);
  $this->assertSame(0,DB::table('assessment_calendar')->count());
 }
 public function test_persian_column_infolist_and_timezone_display_contract():void{
  $this->assertSame('1403/01/01',TextColumn::make('d')->jalaliDate('Y/m/d')->formatState('2024-03-20'));
  $info=\Filament\Infolists\Infolist::make()->state(['d'=>'2024-03-19 20:45:00'])->schema([TextEntry::make('d')->jalaliDateTime('Y/m/d H:i','Asia/Tehran')]);
  $this->assertSame('1403/01/01 00:15',$info->getComponents()[0]->formatState('2024-03-19 20:45:00'));
  $this->assertNull(TextColumn::make('d')->jalaliDate()->formatState(null));
 }
 public function test_view_has_translated_calendar_payload_and_stable_livewire_identity():void{
  $x=Livewire::test(CalendarContractForm::class);$html=$x->html();
  foreach(['filamentJalaliFormComponent','jalali-picker','wire:ignore','wire:key=','rtl:flex-row-reverse']as$text)$this->assertStringContainsString($text,$html);
  $field=$x->instance()->form->getComponent('data.day');
  $this->assertFalse($field->isNative());$this->assertSame(6,$field->getFirstDayOfWeek());
 }
}
