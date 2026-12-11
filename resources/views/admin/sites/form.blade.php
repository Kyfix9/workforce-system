@php
    $editing = (bool) $site;
    $v = fn ($key, $default = null) => old($key, $editing ? $site->$key : $default);
@endphp
<x-app-layout :title="$editing ? 'Edit site' : 'New site'">
    <x-slot name="header">{{ $editing ? 'Edit site' : 'New site' }}</x-slot>

    <x-card :title="$editing ? $site->site_name : 'New working location'" class="max-w-2xl">
        <form method="POST" action="{{ $editing ? route('admin.sites.update', $site) : route('admin.sites.store') }}" class="space-y-5"
              x-data="{
                  address: @js($v('address', '')),
                  week: @js($v('work_week', 'mon_fri')),
                  touched: {{ $editing || old('work_week') ? 'true' : 'false' }},
                  auto: false,
                  states: @js(\App\Support\WorkWeek::SUN_THU_STATES),
                  check() {
                      const sunThu = this.states.some(s => (this.address || '').toLowerCase().includes(s));
                      if (sunThu && this.week !== 'sun_thu') { this.week = 'sun_thu'; this.auto = true; }
                      else if (! sunThu && ! this.touched && this.week !== 'mon_fri') { this.week = 'mon_fri'; this.auto = false; }
                  }
              }">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div><x-input-label for="site_name" value="Site name" /><x-text-input id="site_name" name="site_name" class="mt-1 block w-full" :value="$v('site_name')" required maxlength="150" /><x-input-error :messages="$errors->get('site_name')" class="mt-1" /></div>
            <div>
                <x-input-label for="address" value="Address" />
                <textarea id="address" name="address" rows="2" maxlength="255" x-model="address" @input.debounce.300ms="check()" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <x-input-error :messages="$errors->get('address')" class="mt-1" />
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><x-input-label for="contact_name" value="Contact person" /><x-text-input id="contact_name" name="contact_name" class="mt-1 block w-full" :value="$v('contact_name')" required /><x-input-error :messages="$errors->get('contact_name')" class="mt-1" /></div>
                <div><x-input-label for="contact_phone" value="Contact phone" /><x-text-input id="contact_phone" name="contact_phone" class="mt-1 block w-full" :value="$v('contact_phone')" required /><x-input-error :messages="$errors->get('contact_phone')" class="mt-1" /></div>
            </div>
            <div>
                <x-input-label for="work_week" value="Working week" />
                <select id="work_week" name="work_week" x-model="week" @change="touched = true; auto = false" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach (\App\Support\WorkWeek::OPTIONS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-amber-700" x-show="auto" x-cloak>Set to Sunday to Thursday because the address mentions Kelantan, Terengganu or Kedah. You can change it.</p>
                <p class="mt-1 text-xs text-slate-500">Days off are shown as gaps on the schedule board and are not counted in reports.</p>
                <x-input-error :messages="$errors->get('work_week')" class="mt-1" />
            </div>
            <div class="flex gap-3">
                <x-primary-button>{{ $editing ? 'Save changes' : 'Add site' }}</x-primary-button>
                <x-button-link :href="route('admin.sites.index')" variant="secondary">Cancel</x-button-link>
            </div>
        </form>
    </x-card>
</x-app-layout>
