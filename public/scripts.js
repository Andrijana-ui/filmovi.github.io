let sviFilmovi = [];

fetch('movies.csv')
  .then(res => res.text())
  .then(csv => {

    const data = Papa.parse(csv, {
      header: true,
      skipEmptyLines: true
    });

    sviFilmovi = data.data;

    render(sviFilmovi);

  });

function render(filmovi) {

  const tbody = document.getElementById('tbody');

  tbody.innerHTML = '';

  if (filmovi.length === 0) {

    tbody.innerHTML = `
      <tr>
        <td colspan="7">Nema rezultata.</td>
      </tr>
    `;

    return;
  }

  filmovi.forEach(film => {

    const row = document.createElement('tr');

    row.innerHTML = `
      <td>${film.Naslov}</td>
      <td>${film.Zanr}</td>
      <td>${film.Godina}</td>
      <td>${film.Trajanje_min}</td>
      <td>${film.Ocjena}</td>
      <td>${film.Rezisery}</td>
      <td>${film.Zemlja_porijekla}</td>
       <td>
        <button class="dodaj-btn">
          Dodaj
        </button>
      </td>
    `;

    tbody.appendChild(row);

    const dodajBtn =
      row.querySelector('.dodaj-btn');

    dodajBtn.addEventListener('click', () => {

      dodajUKosaricu(film);

});

  });

}


const naslovInput =
  document.getElementById('filter-naslov');

const drzavaSelect =
  document.getElementById('filter-drzava');

const ocjenaInput =
  document.getElementById('filter-ocjena');

const ratingValue =
  document.getElementById('rating-value');

const zanrRadio =
  document.querySelectorAll('input[name="zanr"]');


ocjenaInput.addEventListener('input', () => {

  ratingValue.textContent = ocjenaInput.value;

  filtriraj();

});


naslovInput.addEventListener('input', filtriraj);

drzavaSelect.addEventListener('change', filtriraj);

zanrRadio.forEach(radio => {

  radio.addEventListener('change', filtriraj);

});


function filtriraj() {

  const naslov =
    naslovInput.value.toLowerCase();

  const drzava =
    drzavaSelect.value;

  const minimalnaOcjena =
    Number(ocjenaInput.value);

  const zanr =
    document.querySelector(
      'input[name="zanr"]:checked'
    ).value;

  const filtrirani = sviFilmovi.filter(film => {

    const naslovMatch =
      film.Naslov.toLowerCase().includes(naslov);

    const drzavaMatch =
      !drzava ||
      film.Zemlja_porijekla.includes(drzava);

    const ocjenaMatch =
      Number(film.Ocjena) >= minimalnaOcjena;

    const zanrMatch =
      !zanr ||
      film.Zanr.includes(zanr);

    return (
      naslovMatch &&
      drzavaMatch &&
      ocjenaMatch &&
      zanrMatch
    );

  });

  render(filtrirani);

}



let kosarica = [];

function dodajUKosaricu(film) {

  const postoji = kosarica.some(
    f => f.Naslov === film.Naslov
  );

  if (postoji) {

    alert('Film je već u košarici!');

    return;
  }

  kosarica.push(film);

  osvjeziKosaricu();

}

function osvjeziKosaricu() {

  const lista =
    document.getElementById('lista-kosarice');

  lista.innerHTML = '';

  kosarica.forEach((film, index) => {

    const li =
      document.createElement('li');

    li.innerHTML = `
      <strong>${film.Naslov}</strong>
      (${film.Godina}) - ${film.Zanr}

      <button class="ukloni-btn">
        Ukloni
      </button>
    `;

    const ukloniBtn =
      li.querySelector('.ukloni-btn');

    ukloniBtn.addEventListener('click', () => {

      ukloniIzKosarice(index);

    });

    lista.appendChild(li);

  });

}

function ukloniIzKosarice(index) {

  kosarica.splice(index, 1);

  osvjeziKosaricu();

}



document
  .getElementById('potvrdi-kosaricu')
  .addEventListener('click', () => {

    if (kosarica.length === 0) {

      alert('Košarica je prazna!');

      return;

    }

    alert(
      `Uspješno ste dodali ${kosarica.length} filmova u košaricu!`
    );

    kosarica = [];

    osvjeziKosaricu();

});