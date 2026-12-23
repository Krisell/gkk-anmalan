@extends('layouts.inside')

@section('inside')
<div class="container mx-auto">
    <div>
      <img class="mx-auto" style="height: 150px;" src="https://goteborg-kraftsportklubb.web.app/img/logo-min.png">
    </div>

    <div class="row justify-content-center">
        <div class="col-md-10">
            <div style="text-align: center">
                <div>
                  <h3 class="text-center mt-6 font-thin text-xl">
            På grund av inaktivitet har ditt konto inaktiverats. <br>Vänligen kontakta styrelsen via Discord eller info@gkk-styrkelyft.se för att återaktivera ditt konto.
                  </h3>
                </div>
                <a href="/insidan" class="mt-8 inline-block rounded-full px-6 py-3 font-semibold text-gkk ring-2 ring-gkk/20 transition hover:-translate-y-0.5">Försök igen</a>
            </div>
        </div>
    </div>
</div>
@endsection
