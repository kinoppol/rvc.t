<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">งานวิจัยนักเรียน นักศึกษา</h2>

      <!-- tarea -->
      <div id="tarea">
        <div class="text-right my-3">
          <button id="btn-add">
            <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
          </button>
        </div>
        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      </div>
      <!-- tarea -->

      <!-- farea -->
      <div id="farea" class="w-full md:w-1/2 mx-auto hidden">
        <input type="hidden" id="id" />
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="edu">ปีการศึกษา</label>
          <input type="radio" id="edu0" name="edu" value="2566" class="ml-4"> 2566
          <input type="radio" id="edu1" name="edu" value="2567" class="ml-4"> 2567
          <input type="radio" id="edu2" name="edu" value="2568" class="ml-4" checked> 2568
          <input type="radio" id="edu3" name="edu" value="2569" class="ml-4"> 2569
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="level">ระดับการศึกษา</label>
          <input type="radio" id="rad0" name="level" value="2" class="ml-4" checked> ปวช.
          <input type="radio" id="rad1" name="level" value="3" class="ml-4"> ปวส.
          <input type="radio" id="rad2" name="level" value="4" class="ml-4"> ป.ตรี
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="t">
            ชื่องานวิจัย <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="t" type="text" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="author">
            ผู้วิจัย <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="author" type="text" placeholder="เข่น 1) นายสมชาย หนองฮี 2) นายสมชาติ รักดี" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="advisor">
            ครูที่ปรึกษา <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="advisor" type="text" placeholder="เช่น นางสาวกนกพร รักดี" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="abstract">
            บทคัดย่อ
          </label>
          <textarea rows="5" class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="abstract" placeholder="ป้อนบทคัดย่อ"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="url">
            ที่อยู่เว็บไซต์ <span class="text-red-600"></span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="url" type="url" placeholder="ป้อนที่อยู่เว็บไซต์" />
        </div>
        <div id="message" class="mt-2 text-red-600"></div>
        <div class="mt-2 text-center flex flex-row">
          <button id="btn-save" type="button" class="border p-2 text-white bg-blue-600 rounded-md">บันทึก</button>
          <button id="btn-cancel" type="button"
            class="border p-2 bg-slate-300 rounded-md ml-3">ยกเลิก</button>
        </div>
      </div>
      <!-- farea -->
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
    let people_dep_id = <?php echo (int)($_GET["people_dep_id"] ?? 0) ?>;

    let cols = [{
        title: '#',
        width: '5%',
        render: function(data, type, row, meta) {
          let sum = meta.row + 1
          return `${sum}`
        }
      },
      {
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
      },
      {
        title: 'จัดการข้อมูล',
        width: '15%',
        render: function(data, type, row, meta) {
          return `<button class="btn-edit mr-4" type="button" data-id="${row.id}" data-is_open="${row.status}"><i class="fa-solid fa-edit text-green-600 cursor-pointer"></i></button><button class="btn-delete" type="button" data-id="${row.id}" data-title="${row.status}"><i class="fa-solid fa-trash text-red-600 cursor-pointer"></i></button>`
        }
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
      }
    }) //$("#iTable")

    $.getJSON("controllers/research_controller.php?flag=get", await
      function(res) {
        if (res.success) {
          datas = res["data"]
          tbl.rows().remove().draw()
          tbl.rows.add(datas).draw();

          //btn-edit
          $('#iTable tbody').on('click', '.btn-edit', async function() {
            let row = $(this).closest('tr')
            let data = tbl.row(row).data()
            let _id = data.r_id
            let _edu = data.edu
            let _level = data.level
            let _title = data.title
            let _author = data.author
            let _advisor = data.advisor
            let _abstract = data.abstract
            let _url = data.url

            controlForm(true)
            $("#id").val(_id)
            $(`input[type="radio"][name="edu"][value="${_edu}"]`).prop('checked', true);
            $(`input[type="radio"][name="level"][value="${_level}"]`).prop('checked', true);
            $("#t").val(_title)
            $("#author").val(_author)
            $("#advisor").val(_advisor)
            $("#abstract").val(_abstract)
            $("#url").val(_url)
          }) // btn-edit

          //btn-delete
          $('#iTable tbody').on('click', '.btn-delete', async function() {
            let row = $(this).closest('tr')
            let data = tbl.row(row).data()
            let _id = data.r_id
            let _title = data.title
            $.confirm({
              title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
              content: `<div class="text-center text-sm"> ต้องการลบ "${_title}" หรือไม่</div>`,
              useBootstrap: false,
              boxWidth: '40%',
              buttons: {
                'ใช่': async function() {
                  $.post("controllers/research_controller.php?flag=delete", {
                    id: _id
                  }, function(res) {
                    if (res.success) {
                      $("#main").load(`pages/admin/research.php?people_dep_id=${people_dep_id}`)
                    } else {
                      console.log(`Error on delete id = ${_id}`);
                    }
                  }, "json")
                },
                'ปิดหน้าต่าง': async function() {},
              }
            })
          }) // btn-delete

          // Details
          $(".do-detail").click(function() {
            let title = $(this).data("title")
            let pdn = $(this).data("pdn")
            let author = $(this).data("author")
            let advisor = $(this).data("advisor")
            let abstract = $(this).data("abstract") != "" ? `<span>บทคัดย่อ: <br><p class=" p-1 px-4 w:full">` + $(this).data("abstract") + `</p></span>` : ""
            let url = $(this).data("url") != "" ? `<a href="` + $(this).data("url") + `" target="_blank" class="text-lg my-4 p-2 border rounded-xl">FULLTEXT</a>` : ""
            let dynamicDiv = $(`<div class="p-4 my-4 text-sm space-y-2">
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

    $("#btn-add").click(() => {
      is_add = true
      controlForm(is_add)
    });

    $("#btn-cancel").click(function() {
      is_add = false
      controlForm(is_add)
    }) //btnAddCancel

    const controlForm = (flag) => {
      if (flag) {
        $("#id").val("")
        $("#t").val("")
        $("#author").val("")
        $("#advisor").val("")
        $("#abstract").val("")
        $("#url").val("")
        $("#tarea").addClass("hidden")
        $("#farea").removeClass("hidden")
        $("#t").focus()
      } else {
        $("#tarea").removeClass("hidden")
        $("#farea").addClass("hidden")
      }
    } //control form

    $("#btn-save").click(async () => {
      let id = $("#id").val()
      let edu = $("input[name='edu']:checked").val()
      let level = $("input[name='level']:checked").val()
      let _title = $("#t").val()
      let author = $("#author").val()
      let advisor = $("#advisor").val()
      let abstract = $("#abstract").val()
      let url = $("#url").val()

      // console.log("id:", id, "edu: ", edu, "level: ", level, "title: ", _title, "author: ", author, "advisor: ", advisor, "abstract: ", abstract, "url: ", url)
      // return

      // return
      if (_title.length == 0 || author.length == 0 || advisor.length == 0) {
        $("#message").removeClass("hidden")
        $("#message").text("กรุณากรอกข้อมูลให้ครบถ้วน").show().fadeOut(3000)
        setTimeout(() => {
          $("#message").addClass("hidden")
        }, 3000)
        return
      }

      let _data = id.length == 0 ? {
        edu: edu,
        level: level,
        title: _title,
        author: author,
        advisor: advisor,
        abstract: abstract,
        url: url,
        people_dep_id: people_dep_id
      } : {
        id: id,
        edu: edu,
        level: level,
        title: _title,
        author: author,
        advisor: advisor,
        abstract: abstract,
        url: url,
        people_dep_id: people_dep_id
      }


      $.post("controllers/research_controller.php?flag=save", _data, await
        function(res) {
          if (res.success) {
            $("#main").load(`pages/admin/research.php?people_dep_id=${people_dep_id}`)
          } else {
            $("#message").text("## โปรดตรวจสอบข้อมูล ##").show().fadeOut(
              3000)
          }
        }, "json")
      isAdd = false
      controlForm(is_add)
    })


  })
</script>