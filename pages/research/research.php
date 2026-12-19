<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">งานวิจัยนักเรียน นักศึกษา</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>

  </div>

</div>

<script>
  function nl2br(str, is_xhtml) {
    if (typeof str === "undefined" || str === null) {
      return "";
    }
    var breakTag =
      is_xhtml || typeof is_xhtml === "undefined" ? "<br />" : "<br>";
    return (str + "").replace(
      /([^>\r\n]?)(\r\n|\n\r|\r|\n)/g,
      "$1" + breakTag + "$2",
    );
  }

  $().ready(async () => {
    let is_add = null
    let datas = null
    let groupColumn = 0
    let people_dep_id = null
    let i = 0

    let cols = [{
        title: "",
        data: "people_dep_name",
        visible: false
      },
      {
        title: "ปีการศึกษา",
        width: '10%',
        data: "edu",
      },
      {
        title: 'ระดับ',
        width: '10%',
        data: 'level',
        render: function(data, type, row, meta) {
          switch (data) {
            case 2:
              return "ปวช.";
            case 3:
              return "ปวส.";
            case 4:
              return "ป.ตรี";
          }
        }
      },
      {
        title: "ชื่องานวิจัย",
        width: '20%',
        render: function(data, type, row, meta) {
          return `<span class="do-detail text-blue-500 cursor-pointer" data-pdn="${row.people_dep_name}" data-title="${row.title}" data-author="${row.author}" data-advisor="${row.advisor}" data-abstract="${row.abstract}" data-url="${row.url}"><i class="fa-solid fa-magnifying-glass"></i> ${row.title}</span>`
        }
      },
      {
        title: "ผู้วิจัย",
        width: '20%',
        data: "author"
      },
      {
        title: "ที่ปรึกษา",
        width: '20%',
        data: "advisor"
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      order: [
        [0, 'asc']
      ],
      pageLength: 50,
      paging: true,
      info: true,
      filter: true,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoFiltered: " (กรองจาก _MAX_ รายการ)",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##"
      },
      columnDefs: [{
        visible: true,
        targets: groupColumn
      }],
      order: [
        [groupColumn, 'asc']
      ],
      drawCallback: function(settings) {
        var api = this.api();
        var rows = api.rows({
          page: 'current'
        }).nodes();
        var last = null;
        api.column(groupColumn, {
            page: 'current'
          })
          .data()
          .each(function(group, j) {
            if (last !== group) {
              $(rows)
                .eq(j)
                .before(
                  `<tr class="text-blue-600"><td colspan="6">${group}</td></tr>`
                );
              last = group;
            }
          });
      },
    }) //$("#iTable")

    $.getJSON("controllers/research_controller.php?flag=get", await
      function(res) {
        if (res.success) {
          datas = res["data"]
          tbl.rows().remove().draw()
          tbl.rows.add(datas).draw();

          // Details
          $(".do-detail").click(function() {
            let pdn = $(this).data("pdn")
            let title = $(this).data("title")
            let author = $(this).data("author")
            let advisor = $(this).data("advisor")
            let abstract = $(this).data("abstract") != "" ? `<span>บทคัดย่อ: <br><p class=" p-1 px-4 w:full">` + $(this).data("abstract") + `</p></span>` : ""
            let url = $(this).data("url") != "" ? `<a href="` + $(this).data("url") + `" target="_blank" class="text-lg my-6 p-2 border rounded-xl">FULLTEXT</a>` : ""
            let dynamicDiv = $(`<div class="p-4  py-6 text-sm space-y-2">
            <p><span class="w-1/2">${pdn}</p>
            <p><span class="w-1/2">ชื่องานวิจัย: </span> ${title}</p>
            <p><span class="w-1/2">ผู้วิจัย: </span> ${author}</p>
            <p><span class="w-1/2">ที่ปรึกษา: </span> ${advisor}</p>
            <p>${nl2br(abstract)}</p>
            <p class="w-full text-center">${url}</p>
            </div>`);

            // Set the dynamic content using the .html() method
            dynamicDiv.html();

            // Initialize the dialog
            dynamicDiv.dialog({
              modal: true,
              title: 'งานวิจัยนักเรียน นักศึกษา',
              width: '640',
              // Optional: configure other options like buttons, width, etc.
              buttons: {
                "ปิดหน้าต่าง": function() {
                  $(this).dialog("close");
                }
              },
              // Important for dynamic dialogs: ensure the DOM element is removed on close
              close: function() {
                $(this).remove();
              }
            });
          })
        }
      })

  })
</script>