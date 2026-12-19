<?php require_once('../../auto_load.php'); ?>
<?php require_once("./auth.php") ?>
<?php 
  // echo $_SESSION["sess_system"][0]["system_depgroup_id"];
  $is_dept = 1;
  if (isset($_SESSION["sess_system"])):
    if ($_SESSION["sess_system"][0]["system_depgroup_id"] == "4"):
      $is_dept = 0;
    endif;
  else:
    print_r($_SESSION["sess_system"][0]["system_depgroup_id"]);
  endif;
?>


<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">รายงานประกอบประเมินการปฏิบัติงาน</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let i = 0
    let datas = null // data project
    let people_dep_id = <?php echo (int)($_GET["people_dept_id"] ?? 0) ?>;
    let is_dept = <?php echo $is_dept ?>;

    let cols = [{
        title: "#",
        width: '5%',
        render: function(data, type, row, meta) {
          return '#'
        }
      },
      {
        title: 'ปีการศึกษา',
        data: "edu",
        width: '15%',
      },
      {
        title: 'ชื่อ-สกุล',
        width: '20%',
        render: function(data, type, row, meta) {
          return `${row.people_name} ${row.people_surname}`
        }
      },
      {
        title: 'เอกสารประกอบ',
        data: "title",
        width: '30%',
        render: function(data, type, row, meta) {
          if (row.url === '-') {
            return `-`
          }
          return `<a href="${row.url}" target="_blank" class="text-blue-600 hover:underline">เอกสารประกอบ</a>`
        }
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: true,
      data: datas,
      columns: cols,
      rowId: 'id',
      pageLength: 50,
      paging: true,
      info: true,
      filter: true,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        infoFiltered: ' - จากทั้งหมด _MAX_ รายการ',
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##",
      },
    }) //$("#iTable")

    let url = ""
    if (is_dept == 1)
      url = `controllers/people_item_controller.php?flag=get_item_dept&people_dep_id=${people_dep_id}`
    else
      url = `controllers/people_item_controller.php?flag=get_item_job&people_dep_id=${people_dep_id}`

    console.log(url)
    $.getJSON(url, 
      await function(res) {
        if (res.success) {
          datas = res["data"]
          tbl.rows().remove().draw()
          tbl.rows.add(datas).draw();
        }
      })

  }) // ready
</script>