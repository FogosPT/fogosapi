<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => app()->version());

// LEGACY
Route::get('/new/fires', '\App\Http\Controllers\LegacyController@newFires');
Route::get('/fires/data', '\App\Http\Controllers\LegacyController@firesData');

Route::group(['prefix' => 'fires'], function () {
    Route::get('/', '\App\Http\Controllers\LegacyController@fires');
    Route::get('/danger', '\App\Http\Controllers\LegacyController@firesDanger');
    Route::get('/status', '\App\Http\Controllers\LegacyController@firesStatus');
});

Route::group(['prefix' => 'madeira'], function () {
    Route::get('/fires', '\App\Http\Controllers\LegacyController@firesMadeira');
    Route::get('/fires/status', '\App\Http\Controllers\LegacyController@firesStatusMadeira');
});

Route::group(['prefix' => 'v1'], function () {
    Route::get('warnings', '\App\Http\Controllers\LegacyController@warnings');
    Route::get('warnings/site', '\App\Http\Controllers\LegacyController@warningsSite');
    Route::get('madeira/warnings', '\App\Http\Controllers\LegacyController@warningsMadeira');
    Route::get('now', '\App\Http\Controllers\LegacyController@now');
    Route::get('now/data', '\App\Http\Controllers\LegacyController@nowData');
    Route::get('status', '\App\Http\Controllers\LegacyController@status');
    Route::get('active', '\App\Http\Controllers\LegacyController@active');
    Route::get('aerial', '\App\Http\Controllers\LegacyController@aerial');
    Route::get('stats', '\App\Http\Controllers\LegacyController@stats');
    Route::get('risk', '\App\Http\Controllers\LegacyController@risk');
    Route::get('risk-today', '\App\Http\Controllers\LegacyController@riskToday');
    Route::get('risk-tomorrow', '\App\Http\Controllers\LegacyController@riskTomorrow');
    Route::get('risk-after', '\App\Http\Controllers\LegacyController@riskAfter');
    Route::get('list', '\App\Http\Controllers\LegacyController@listConcelho');

    Route::group(['prefix' => 'stats'], function () {
        Route::get('8hours', '\App\Http\Controllers\LegacyController@stats8hours');
        Route::get('8hours/yesterday', '\App\Http\Controllers\LegacyController@stats8hoursYesterday');
        Route::get('last-night', '\App\Http\Controllers\LegacyController@lastNight');
        Route::get('week', '\App\Http\Controllers\LegacyController@statsWeek');
        Route::get('today', '\App\Http\Controllers\LegacyController@statsToday');
        Route::get('yesterday', '\App\Http\Controllers\LegacyController@statsYesterday');
        Route::get('burn-area', '\App\Http\Controllers\LegacyController@burnedAreaLastDays');
        Route::get('motive', '\App\Http\Controllers\LegacyController@motivesThisMonths');
    });
});

Route::group(['prefix' => 'v2'], function () {
    Route::group(['prefix' => 'other'], function () {
        Route::get('mobile-contributors', '\App\Http\Controllers\OtherController@getMobileContributors');
    });

    Route::group(['prefix' => 'incidents'], function () {
        Route::get('search', '\App\Http\Controllers\IncidentController@search');
        Route::get('locations', '\App\Http\Controllers\IncidentController@locations');
        Route::get('active/kml', '\App\Http\Controllers\IncidentController@activeKML');
        Route::get('active', '\App\Http\Controllers\IncidentController@active');
        Route::get('1000ha-burned', '\App\Http\Controllers\IncidentController@burnMoreThan1000');
        Route::get('{id}/kml', '\App\Http\Controllers\IncidentController@kml');
        Route::get('{id}/kmlVost', '\App\Http\Controllers\IncidentController@kmlVost');
        Route::get('{id}/kmlFirms', '\App\Http\Controllers\IncidentController@kmlFIRMS');
        Route::get('{id}/kml/history', '\App\Http\Controllers\IncidentController@kmlHistory');
        Route::get('{id}/kml/history/{historyId}', '\App\Http\Controllers\IncidentController@kmlHistoryDetail');

        Route::get('{id}/perimeter', '\App\Http\Controllers\FirePerimetersController@perimeterByIncident');
        Route::get('{id}/simulation', '\App\Http\Controllers\FirePerimetersController@simulationByIncident');

        Route::post('{id}/posit', '\App\Http\Controllers\IncidentController@addPosit')->middleware('write.key');
        Route::post('{id}/kml', '\App\Http\Controllers\IncidentController@addKML')->middleware('write.key');

        Route::get('{id}/photos', '\App\Http\Controllers\IncidentPhotoController@publicList');
        Route::post('{id}/photos/all', '\App\Http\Controllers\IncidentPhotoController@listAll')->middleware('photo.modauth');
        Route::post('{id}/photos', '\App\Http\Controllers\IncidentPhotoController@upload')
            ->middleware('photo.ratelimit');

        Route::post('{id}/live-activity/register', '\App\Http\Controllers\LiveActivityController@register')
            ->middleware('liveactivity.ratelimit');
        Route::post('{id}/live-activity/unregister', '\App\Http\Controllers\LiveActivityController@unregister');
    });

    Route::group(['prefix' => 'photos'], function () {
        Route::get('latest', '\App\Http\Controllers\IncidentPhotoController@latest');
        Route::post('{photoId}/delete', '\App\Http\Controllers\IncidentPhotoController@destroy')
            ->middleware('photo.modauth');
    });

    Route::group(['prefix' => 'moderation/photos', 'middleware' => 'photo.modauth'], function () {
        Route::get('/', '\App\Http\Controllers\PhotoModerationController@index');
        Route::post('{photoId}/approve', '\App\Http\Controllers\PhotoModerationController@approve');
        Route::post('{photoId}/reject', '\App\Http\Controllers\PhotoModerationController@reject');
    });

    // The photo file for moderators: a short-lived signed URL (from the
    // moderation listing) instead of the key header, so it works in <img src>.
    // The moderation frontend appends a `cacheBuster` to every image URL, so
    // it is left out of the signature.
    Route::get('moderation/photos/{photoId}/image', '\App\Http\Controllers\PhotoModerationController@image')
        ->middleware('signed:relative,cacheBuster')
        ->name('moderation.photos.image');

    Route::group(['prefix' => 'weather'], function () {
        Route::get('thunders', '\App\Http\Controllers\WeatherController@thunders');
        Route::get('stations', '\App\Http\Controllers\WeatherController@stations');
        Route::get('stations/ipma', '\App\Http\Controllers\WeatherController@stationsIpma');
        Route::get('stations/{id}/observations', '\App\Http\Controllers\WeatherController@stationObservations')->where('id', '[0-9]+');
        Route::get('stations/{id}/daily', '\App\Http\Controllers\WeatherController@stationDaily')->where('id', '[0-9]+');
        Route::get('daily', '\App\Http\Controllers\WeatherController@daily');
        Route::get('observations', '\App\Http\Controllers\WeatherController@observations');
        Route::get('waves', '\App\Http\Controllers\WeatherController@waves');
        Route::get('ipma-services', '\App\Http\Controllers\WeatherController@ipmaServicesHTTPS');
        Route::group(['prefix' => 'aemet'], function () {
            Route::get('stations', '\App\Http\Controllers\AemetController@stations');
            Route::get('observations', '\App\Http\Controllers\AemetController@observations');
            Route::get('stations/{id}/observations', '\App\Http\Controllers\AemetController@stationObservations')->where('id', '[0-9A-Za-z]+');
            Route::get('stations/{id}/daily', '\App\Http\Controllers\AemetController@stationDaily')->where('id', '[0-9A-Za-z]+');
        });
    });

    Route::group(['prefix' => 'fire'], function () {
        Route::get('perimeters', '\App\Http\Controllers\FirePerimetersController@perimeters');
        Route::get('simulation', '\App\Http\Controllers\FirePerimetersController@simulation');
        Route::get('perimeters/uncorrelated', '\App\Http\Controllers\FirePerimetersController@uncorrelated');
    });

    Route::group(['prefix' => 'rcm'], function () {
        Route::get('today', '\App\Http\Controllers\RCMController@today');
        Route::get('update', '\App\Http\Controllers\RCMController@update')->middleware('write.key');
        Route::get('tomorrow', '\App\Http\Controllers\RCMController@tomorrow');
        Route::get('after', '\App\Http\Controllers\RCMController@after');
        Route::get('parish', '\App\Http\Controllers\RCMController@parish');
        Route::get('ipma/d{day}', '\App\Http\Controllers\RCMController@ipma')->where('day', '[0-4]');
    });

    Route::group(['prefix' => 'planes'], function () {
        Route::get('/', '\App\Http\Controllers\PlanesController@index');
        Route::get('active', '\App\Http\Controllers\PlanesController@active');
        Route::get('recent', '\App\Http\Controllers\PlanesController@recent');
        Route::get('{icao}/track', '\App\Http\Controllers\PlanesController@track');
        Route::get('{icao}', '\App\Http\Controllers\PlanesController@icao');
    });

    Route::group(['prefix' => 'warnings'], function () {
        Route::get('ipma', '\App\Http\Controllers\WarningsController@ipma');
        Route::get('ipma/history', '\App\Http\Controllers\WarningsController@history');
        Route::get('ipma/areas', '\App\Http\Controllers\WarningsController@areas');
        Route::get('aemet', '\App\Http\Controllers\AemetController@warnings');
        Route::get('aemet/history', '\App\Http\Controllers\AemetController@history');
        Route::get('aemet/zones', '\App\Http\Controllers\AemetController@zones');
        Route::post('add', '\App\Http\Controllers\WarningsController@add')->middleware('write.key');
        Route::post('add/agif', '\App\Http\Controllers\WarningsController@addAgif')->middleware('write.key');
    });

    Route::group(['prefix' => 'seismic'], function () {
        Route::get('events', '\App\Http\Controllers\SeismicController@events');
        Route::get('events/latest', '\App\Http\Controllers\SeismicController@latest');
        Route::get('events/{id}', '\App\Http\Controllers\SeismicController@show');
        Route::get('stats', '\App\Http\Controllers\SeismicController@stats');
        Route::get('stats/gutenberg-richter', '\App\Http\Controllers\SeismicController@gutenbergRichter');
        Route::get('stats/heatmap', '\App\Http\Controllers\SeismicController@heatmap');
        Route::get('sources/health', '\App\Http\Controllers\SeismicController@sourcesHealth');
        Route::get('sitemap', '\App\Http\Controllers\SeismicController@sitemap');
    });

    Route::group(['prefix' => 'madeira'], function () {
        Route::get('events', '\App\Http\Controllers\MadeiraController@events');
        Route::get('events/current', '\App\Http\Controllers\MadeiraController@current');
        Route::get('events/{id}', '\App\Http\Controllers\MadeiraController@show');
        Route::get('events/{id}/timeline', '\App\Http\Controllers\MadeiraController@timeline');
        Route::get('occurrences', '\App\Http\Controllers\MadeiraController@occurrences');
        Route::get('occurrences/{id}/history', '\App\Http\Controllers\MadeiraController@occurrenceHistory');
    });

    Route::group(['prefix' => 'stats'], function () {
        Route::group(['prefix' => 'today'], function () {
            Route::get('ignitions-hourly', '\App\Http\Controllers\StatsController@ignitionsHourly');
        });
        Route::get('means-peak', '\App\Http\Controllers\StatsController@meansPeak');
    });
});
