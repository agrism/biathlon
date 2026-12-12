@php
    $isTeamDiscipline = $isTeamDiscipline ?? ($forecast->competition ? \App\Enums\DisciplineEnum::tryFrom($forecast->competition->discipline_remote_id)?->isTeamDiscipline() : false);
@endphp
<div class="space-y-6">
    <!-- Top Back Navigation Bar -->
    <div class="flex items-center justify-between gap-3 mb-4">
        <a href="{{ route('forecasts.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 text-xs font-bold border border-slate-200/90 shadow-2xs hover:shadow-xs transition-all">
            <i class="fa-solid fa-arrow-left text-[11px] text-slate-400"></i>
            <span>Back to Predictions</span>
            @if($forecast->competition?->event?->short_description)
                <span class="text-slate-300">•</span>
                <span class="text-sky-600 font-semibold">{{ $forecast->competition->event->short_description }}</span>
            @endif
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('forecasts.summary.index') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100/80 text-amber-800 text-xs font-bold border border-amber-200/70 transition-all">
                <i class="fa-solid fa-trophy text-amber-600 text-[11px]"></i>
                <span class="hidden sm:inline">Leaderboard Standings</span>
                <span class="sm:hidden">Standings</span>
            </a>
        </div>
    </div>

    <div id="selected-athletes">
        <!-- Competition Header Card -->
        <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-sky-950 text-white rounded-none p-6 shadow-xl relative overflow-hidden mb-6">
            <div class="absolute -right-8 -bottom-8 opacity-10 text-9xl">
                <i class="fa-solid fa-person-skiing"></i>
            </div>
            
            <div class="relative z-10">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="px-2.5 py-1 rounded-full bg-sky-500/20 text-sky-300 border border-sky-400/30 text-xs font-bold uppercase tracking-wider">
                        {{ $forecast->competition->event->short_description ?? 'World Cup' }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-white/10 text-slate-200 text-xs font-medium">
                        {{ $forecast->competition->discipline_remote_id }} &bull; {{ $forecast->competition->km ?? '' }}
                    </span>
                    @if($forecast->submit_deadline_at)
                        <span class="px-2.5 py-1 rounded-full {{ $forecast->submit_deadline_at->gt(now()) ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30' }} text-xs font-semibold">
                            <i class="fa-regular fa-clock mr-1"></i>
                            {{ $forecast->submit_deadline_at->gt(now()) ? 'Deadline: '.$forecast->submit_deadline_at->toLatviaTime('d M H:i') : 'Closed' }}
                        </span>
                    @endif
                </div>

                <h1 class="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight text-white">
                    {!! $forecast?->competition->getTitle() !!}
                </h1>
            </div>
        </div>

        @php
            $displayUser = $targetUser ?? (auth()->check() ? auth()->user() : null);
            $displayName = is_object($displayUser) ? ($displayUser->name ?? null) : null;
            $displayId = is_object($displayUser) ? ($displayUser->id ?? null) : null;
            $isOwnPrediction = auth()->check() && $displayId && auth()->id() === $displayId;

            if ($isOwnPrediction) {
                $podiumTitle = 'Your Prediction Podium';
                $podiumSubtitle = 'Select top 6 athletes before the race start deadline.';
            } elseif (!empty($displayName)) {
                $podiumTitle = $displayName . (str_ends_with(strtolower($displayName), 's') ? "'" : "'s") . ' Prediction Podium';
                $podiumSubtitle = 'Predictions submitted by ' . $displayName . '.';
            } else {
                $podiumTitle = 'Prediction Podium';
                $podiumSubtitle = 'Sign in to create your prediction podium.';
            }
        @endphp

        <!-- 6-Place Prediction Podium Cards Grid -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $podiumTitle }}</h2>
                    <p class="text-xs text-slate-500">{{ $podiumSubtitle }}</p>
                </div>
                <div class="text-xs font-semibold px-3 py-1 rounded-xl bg-slate-100 text-slate-700">
                    Rule: {{ $forecast->type?->name === 'FORECAST_DAINIS_SCHEMA' ? 'Dainis Matrix (Delta)' : 'Classic Places' }}
                </div>
            </div>

            @include('forecasts.partials.user-selected-athletes', [
                'displayUser' => $displayUser,
                'displayName' => $displayName,
                'isOwnPrediction' => $isOwnPrediction,
                'startingUserTempIds' => $startingUserTempIds ?? [],
            ])
        </div>

        <!-- Bid Summary / Results Section -->
        @if(!$forecast->final_data->results)
            <!-- Bid Summary (Pre-Race) -->
            <div class="bg-white rounded-none border border-slate-200 shadow-sm overflow-hidden mt-8">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                            <i class="fa-solid fa-users text-sky-500"></i> All Predictions
                        </h3>
                        <p class="text-xs text-slate-400">Locked predictions will be revealed after race start.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-4 py-3">Player</th>
                                <th scope="col" class="px-3 py-3">🥇 1st (Gold)</th>
                                <th scope="col" class="px-3 py-3">🥈 2nd (Silver)</th>
                                <th scope="col" class="px-3 py-3">🥉 3rd (Bronze)</th>
                                <th scope="col" class="px-3 py-3">4th Place</th>
                                <th scope="col" class="px-3 py-3">5th Place</th>
                                <th scope="col" class="px-3 py-3">6th Place</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($forecast->final_data->users as $user)
                                @php
                                    $isThisRowOwn = auth()->check() && ($user->id === auth()->id());
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-slate-900 align-top">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold uppercase border border-slate-200">
                                                {{ substr($user->name, 0, 1) }}
                                            </span>
                                            <span>{{ $user->name }}</span>
                                        </div>
                                    </td>

                                    @foreach($user->getAthletes() as $athlete)
                                        @php
                                            $hasStartList = !empty($startingUserTempIds);
                                            $isNotInStartList = $hasStartList && $athlete->name && !in_array((string)$athlete->tempId, $startingUserTempIds ?? []);
                                            $isHiddenCell = $forecast->submit_deadline_at->gt(now()) && $athlete->isHidden && !$isThisRowOwn && !$isNotInStartList;
                                        @endphp
                                        <td class="px-3 py-3 whitespace-nowrap align-top transition-colors {{ $isNotInStartList ? 'bg-rose-50/90 border-l-2 border-r-2 border-rose-400' : '' }}">
                                            @if($isHiddenCell)
                                                <div class="flex items-center gap-1.5 text-xs text-slate-400 italic h-5">
                                                    <i class="fa fa-eye-slash text-slate-400 text-xs"></i>
                                                    <span>Hidden</span>
                                                </div>
                                            @elseif($athlete->name)
                                                <div class="flex flex-col">
                                                    <div class="flex items-center gap-1.5 font-semibold h-5 {{ $isNotInStartList ? 'text-rose-950 font-bold' : 'text-slate-800' }}">
                                                        @if($athlete->flagUrl)
                                                            <img src="{{ $athlete->flagUrl }}" class="h-3.5 rounded-xs shadow-2xs inline-block">
                                                        @endif
                                                        <span class="truncate max-w-[120px]" title="{{ $athlete->name }}">{{ $athlete->getShortName() }}</span>
                                                        @if($forecast->submit_deadline_at->gt(now()) && $athlete->isHidden && $isThisRowOwn)
                                                            <span title="Hidden from other players"><i class="fa fa-eye-slash text-rose-500 text-[10px]"></i></span>
                                                        @endif
                                                    </div>

                                                    @if($isNotInStartList)
                                                        <div class="mt-1">
                                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider shadow-2xs">
                                                                <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> Not in start list
                                                            </span>
                                                        </div>
                                                    @endif

                                                    <x-cards.athlete-stat :athlete="$athlete" class="flex flex-wrap items-center gap-1 text-[11px] mt-1"></x-cards.athlete-stat>
                                                </div>
                                            @else
                                                <span class="text-slate-300 text-xs h-5 flex items-center">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <!-- Bid Results (Post-Race) -->
            <div class="bg-white rounded-none border border-slate-200 shadow-sm overflow-hidden mt-8">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-slate-50 to-white">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                            <i class="fa-solid fa-trophy text-amber-500"></i> Official Race & Forecast Results
                        </h3>
                        <p class="text-xs text-slate-400">Official IBU finish ranks compared against user forecasts.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-4 py-3">Participant</th>
                                <th scope="col" class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded-md bg-rose-600 text-white">#1 1st</span></th>
                                <th scope="col" class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded-md bg-rose-600 text-white">#2 2nd</span></th>
                                <th scope="col" class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded-md bg-rose-600 text-white">#3 3rd</span></th>
                                <th scope="col" class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded-md bg-rose-600 text-white">#4 4th</span></th>
                                <th scope="col" class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded-md bg-rose-600 text-white">#5 5th</span></th>
                                <th scope="col" class="px-3 py-3"><span class="inline-flex px-2 py-1 rounded-md bg-rose-600 text-white">#6 6th</span></th>
                                <th scope="col" class="px-3 py-3 text-center">Regular</th>
                                <th scope="col" class="px-3 py-3 text-center">Bonus</th>
                                <th scope="col" class="px-4 py-3 text-center font-extrabold text-sky-700 bg-sky-50/50">Total Pts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <!-- Official IBU Results Row -->
                            @foreach([[0,6], [6,6]] as $slices)
                                <tr class="bg-slate-900 text-white font-semibold {{ $slices[0] != 0 ? 'opacity-40 text-xs' : '' }}">
                                    <td class="px-4 py-3 whitespace-nowrap align-top">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-sky-500/20 text-sky-300 text-xs font-bold uppercase">
                                            IBU {{ $slices[0] == 0 ? '(1–6)' : '(7–12)' }}
                                        </span>
                                    </td>

                                    @foreach(collect($forecast->final_data->results)->slice($slices[0], $slices[1])->toArray() as $index => $athlete)
                                        <td class="px-3 py-3 whitespace-nowrap align-top">
                                            <div class="flex flex-col">
                                                <span class="inline-flex self-start px-1.5 py-0.5 mb-1 rounded bg-rose-600 text-white text-[10px] font-black">
                                                    #{{ $slices[0] + $index + 1 }}
                                                </span>
                                                <div class="flex items-center gap-1.5 font-bold h-5">
                                                    @if($athlete->flagUrl)
                                                        <img src="{{ $athlete->flagUrl }}" class="h-3 rounded-xs inline-block">
                                                    @endif
                                                    <span class="font-bold text-white truncate max-w-[120px]">{{ $athlete->getShortName() }}</span>
                                                </div>
                                                <x-cards.athlete-result-data :eventCompetionResult="$isTeamDiscipline ? null : $forecast->competition->results->where('athlete_id', $athlete->id)->first()"></x-cards.athlete-result-data>
                                            </div>
                                        </td>
                                    @endforeach
                                    <td colspan="3" class="px-3 py-3 text-center align-top text-slate-400 text-xs italic">Official Ranks</td>
                                </tr>
                            @endforeach

                            <!-- User Forecast Rows -->
                            @foreach($forecast->final_data->users as $user)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-slate-900 align-top">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold uppercase border border-slate-200">
                                                {{ substr($user->name, 0, 1) }}
                                            </span>
                                            <span>{{ $user->name }}</span>
                                        </div>
                                    </td>

                                    @foreach($user->getAthletes() as $index => $athlete)
                                        @php
                                            $hasStartList = !empty($startingUserTempIds);
                                            $isNotInStartList = $hasStartList && $athlete->name && !in_array((string)$athlete->tempId, $startingUserTempIds ?? []);
                                            $pts = $user->getPointsForAthlete($index, $forecast->final_data->results ?? [], $isTeamDiscipline ?? false);
                                            $reg = (int)$pts['regular'] == $pts['regular'] ? (int)$pts['regular'] : $pts['regular'];
                                            $bon = (int)$pts['bonus'] == $pts['bonus'] ? (int)$pts['bonus'] : $pts['bonus'];
                                            $tot = (int)$pts['total'] == $pts['total'] ? (int)$pts['total'] : $pts['total'];
                                            $tooltipText = "{$reg} regular + {$bon} bonus = {$tot} points";
                                        @endphp
                                        <td class="px-3 py-3 whitespace-nowrap align-top {{ $isNotInStartList ? 'bg-rose-50/80 border-l-2 border-r-2 border-rose-300' : '' }}">
                                            @if($athlete->name)
                                                <div class="relative group/cell cursor-default rounded-lg p-1 -m-1 hover:bg-slate-100/70 transition-colors" title="{{ $tooltipText }}">
                                                    <div class="flex flex-col">
                                                        <div class="flex items-center gap-1.5 font-semibold h-5 {{ $isNotInStartList ? 'text-rose-950 font-bold' : 'text-slate-800' }}">
                                                            @if($athlete->flagUrl)
                                                                <img src="{{ $athlete->flagUrl }}" class="h-3.5 rounded-xs shadow-2xs inline-block">
                                                            @endif
                                                            <span class="truncate max-w-[120px]">{{ $athlete->getShortName() }}</span>
                                                        </div>

                                                        @if($isNotInStartList)
                                                            <div class="mt-1">
                                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider shadow-2xs">
                                                                    <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> DNS
                                                                </span>
                                                            </div>
                                                        @endif

                                                        <x-cards.athlete-result-data
                                                            :eventCompetionResult="$isTeamDiscipline ? null : $forecast->competition->results->where('athlete_id', $athlete->id)->first()"
                                                            :showBadgeTitles="false"
                                                            :predictedPlace="$index + 1"
                                                        ></x-cards.athlete-result-data>
                                                    </div>

                                                    <!-- Points Tooltip on hover -->
                                                    <div class="absolute invisible group-hover/cell:visible opacity-0 group-hover/cell:opacity-100 transition-all duration-150 bottom-full left-1/2 -translate-x-1/2 mb-2 px-2.5 py-1.5 bg-slate-900 text-white text-xs rounded-lg shadow-xl whitespace-nowrap z-30 pointer-events-none">
                                                        <div class="flex items-center gap-1.5 font-bold tracking-tight text-[11px]">
                                                            <span class="text-slate-200 font-semibold">{{ $reg }} regular</span>
                                                            <span class="text-slate-400 font-normal">+</span>
                                                            <span class="text-amber-400 font-semibold">{{ $bon }} bonus</span>
                                                            <span class="text-slate-400 font-normal">=</span>
                                                            <span class="text-sky-300 font-black">{{ $tot }} pts</span>
                                                        </div>
                                                        <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-slate-900"></div>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-slate-300 text-xs h-5 flex items-center">-</span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <td class="px-3 py-3 whitespace-nowrap align-top text-center font-bold text-slate-700">
                                        {{ $regularPoints = $user->getPointsByType(type: \App\Enums\Forecast\AwardPointEnum::REGULAR_POINT) }}
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap align-top text-center font-bold text-amber-600">
                                        +{{ $bonusPoints = $user->getPointsByType(type: \App\Enums\Forecast\AwardPointEnum::BONUS_POINT) }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap align-top text-center font-black text-base text-sky-600 bg-sky-50/40">
                                        {{ $regularPoints + $bonusPoints }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
