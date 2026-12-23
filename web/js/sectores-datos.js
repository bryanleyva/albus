// Contenido de cada sector. Para agregar o cambiar textos, solo editar aquí.
// Farmacéutica viene del Figma. En los otros sectores, el texto del hero es el de las tarjetas
// de la portada y las prendas están vacías hasta que el diseñador pase su contenido
// (si "prendas" está vacío, esa sección no se muestra).
window.SECTORES = {
  farmaceutica: {
    nombre: 'Farmacéutica y laboratorios',
    titulo: 'Uniformes de áreas controladas, lavados con bajo particulado.',
    intro: 'En la industria farmacéutica, una prenda mal lavada es una no conformidad. Procesamos su vestuario con protocolos de higiene, separación y control que responden a ese nivel de exigencia.',
    foto: 'img/sectores/uniformes_de_areas.webp',
    prendas: [
      ['Mandiles y batas de laboratorio', 'img/farmaceutica_y_laboratorio.webp'],
      ['Mamelucos y uniformes de área limpia', 'img/cosmetica.webp'],
      ['Cofias y cubrecalzado textil', 'img/instituciones.webp'],
      ['Paños y textiles de limpieza', 'img/farmaceutica_y_laboratorio.webp'],
      ['Uniformes de producción y almacén', 'img/industria.webp'],
    ],
  },
  cosmetica: {
    nombre: 'Cosmética',
    titulo: 'Insumos específicos que cuidan la prenda y la higiene del proceso.',
    intro: 'Tratamiento con insumos específicos que cuidan la prenda y la higiene del proceso.',
    foto: 'img/cosmetica.webp',
    prendas: [],
  },
  instituciones: {
    nombre: 'Instituciones',
    titulo: 'Gestión integral del vestuario de su institución.',
    intro: 'Gestión integral del vestuario: identificación, recojo, entrega y reparación.',
    foto: 'img/instituciones.webp',
    prendas: [],
  },
  industria: {
    nombre: 'Industria',
    titulo: 'Uniformes de trabajo revisados prenda por prenda.',
    intro: 'Uniformes de trabajo revisados prenda por prenda y devueltos listos para usar.',
    foto: 'img/industria.webp',
    prendas: [],
  },
};
