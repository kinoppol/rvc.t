function getPage(xhr, pos, page) {
  xhr.open("get", page);
  xhr.send()
  if (xhr.status === 200) {
    pos.innerHTML = xhr.responseText;
    // var arr = MyDiv.getElementsByTagName('script')
    // for (var n = 0; n < arr.length; n++)
    //     eval(arr[n].innerHTML)
  } else {
    console.log(`Error: ${xhr.status}, ${xhr.statusText}`);
  }
}

function getJSON(xhr, page) {
  xhr.open("get", page);
  xhr.send()
  if (xhr.status === 200) {
    return xhr.responseText;
  } else {
    console.log(`Error: ${xhr.status}, ${xhr.statusText}`);
  }
}

function parseURLParams(url) {
  var queryStart = url.indexOf("?") + 1,
      queryEnd   = url.indexOf("#") + 1 || url.length + 1,
      query = url.slice(queryStart, queryEnd - 1),
      pairs = query.replace(/\+/g, " ").split("&"),
      parms = {}, i, n, v, nv;

  if (query === url || query === "") return;

  for (i = 0; i < pairs.length; i++) {
      nv = pairs[i].split("=", 2);
      n = decodeURIComponent(nv[0]);
      v = decodeURIComponent(nv[1]);

      if (!parms.hasOwnProperty(n)) parms[n] = [];
      parms[n].push(nv.length === 2 ? v : null);
  }
  return parms;
}