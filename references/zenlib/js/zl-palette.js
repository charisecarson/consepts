(function () {
  'use strict';
  var palettes = [
{id:'mono',name:'Графит',h:90,d1:'#1C1C1C',d2:'#3D3D3D',d3:'#6B6B6B',l1:'#F3F3F3',l2:'#FCFCFC',l3:'#E6E6E6',a1:'#E8E8E8',a2:'#CACACA',a3:'#A8A8A8',a4:'#DEDEDE',a5:'#BABABA',a6:'#929292',mut:'#636363',line:'#D9D9D9'},
{id:'sage',name:'Шалфей',h:102,d1:'#1D2A27',d2:'#33453F',d3:'#4E635E',l1:'#F4F3E8',l2:'#FCFBF5',l3:'#E8E7D3',a1:'#DCE3D6',a2:'#C0CBB8',a3:'#A6B49E',a4:'#F0EED7',a5:'#E2DFB5',a6:'#CDC78A',mut:'#686547',line:'#DBDACA'},
{id:'mist',name:'Туман',h:180,d1:'#2A2C2E',d2:'#4D5C60',d3:'#525266',l1:'#EFF3F2',l2:'#FAFCFB',l3:'#DDE7E5',a1:'#E3EDEB',a2:'#D1E0DE',a3:'#AFC6C4',a4:'#EFF4D2',a5:'#E1E9B0',a6:'#C9D386',mut:'#5B6663',line:'#D5DBD9'},
{id:'calendula',name:'Календула',h:85,d1:'#0B2231',d2:'#013D5A',d3:'#46695A',l1:'#FBF4E6',l2:'#FFFBF2',l3:'#F1E6D2',a1:'#E0E9E6',a2:'#BDD3CE',a3:'#9CB894',a4:'#FBE4C8',a5:'#F8C998',a6:'#F4A258',mut:'#73613A',line:'#E2D8C3'},
{id:'spruce',name:'Ель и терракота',h:91,d1:'#00192F',d2:'#1F3B3B',d3:'#4C6665',l1:'#F4F3F0',l2:'#FCFCFA',l3:'#E4E3DE',a1:'#DFE9E6',a2:'#BFD3CE',a3:'#9AB5AE',a4:'#FBE2DA',a5:'#EFC2B4',a6:'#DB9D8A',mut:'#66635B',line:'#DAD9D5'},
{id:'vista',name:'Вист и апельсин',h:72,d1:'#080829',d2:'#262A5C',d3:'#4A55A8',l1:'#FCF6EF',l2:'#FFFDFA',l3:'#F5E6D3',a1:'#E2E9FE',a2:'#BFCCF6',a3:'#99ABE8',a4:'#FBE6CF',a5:'#FFC896',a6:'#FFA24F',mut:'#70604E',line:'#E0D8CD'},
{id:'dusk',name:'Сумерки',h:267,d1:'#0F1538',d2:'#1A2760',d3:'#203A88',l1:'#F1F4FB',l2:'#FBFCFE',l3:'#E6EAF3',a1:'#E5E9F3',a2:'#C4CEE4',a3:'#9DAED3',a4:'#D7DEED',a5:'#B0BEDC',a6:'#8A9ECB',mut:'#5C6375',line:'#D5D9E3'}
];
  var root = document.documentElement;
  var selected = 'sage';
  try { selected = JSON.parse(localStorage.getItem('zl-pal')) || selected; } catch (e) {}
  function apply(id, save) {
    var palette = palettes.find(function (p) { return p.id === id; }) || palettes[1];
    Object.keys(palette).forEach(function (key) {
      if (key !== 'id' && key !== 'name') root.style.setProperty('--' + key, palette[key]);
    });
    root.dataset.palette = palette.id;
    document.querySelectorAll('meta[name=theme-color]').forEach(function (meta) { meta.content = palette.l1; });
    var button = document.querySelector('[data-palette-next]');
    if (button) { button.title = 'Цветовая схема: ' + palette.name; button.setAttribute('aria-label', 'Следующая цветовая схема. Сейчас: ' + palette.name); }
    if (save) { try { localStorage.setItem('zl-pal', JSON.stringify(palette.id)); } catch (e) {} }
    return palette.id;
  }
  window.ZLPalette = {
    apply: apply,
    next: function () { var index = palettes.findIndex(function (p) { return p.id === root.dataset.palette; }); return apply(palettes[(index + 1) % palettes.length].id, true); }
  };
  apply(selected, false);
})();
