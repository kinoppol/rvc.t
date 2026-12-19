<div class="mt-5 py-8 px-8 max-w-lg mx-auto bg-white rounded-xl shadow-lg space-y-2 sm:py-4 sm:flex sm:items-center sm:space-y-0 sm:space-x-6">
  <div class="text-center space-y-2 space-x-3 sm:text-left">
    <div class="space-y-0.5">
    <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>
</div>

<script>
  $().ready(function() {
    let data = [
      [
          "1/2568",
          2,
          "บันทึกหลังการสอน",
          "งานพัฒนาหลักสูตรการเรียนการสอน",
          "บันทึกหลักสอน",
          "https://mgronline.com",
          1
      ],
      [
          "1/2568",
          4,
          "โครงการสอน (ทุกรายวิชา)",
          "งานพัฒนาหลักสูตรการเรียนการสอน",
          "-",
          "-",
          0
      ],
      [
          "1/2568",
          3,
          "เอกสารประกอบการทำข้อตกลงในการพัฒนา (PA)",
          "งานบุคลากร",
          "PA 68-2",
          "https://mgronline.com",
          1
      ],
      [
          "1/2568",
          3,
          "เอกสารประกอบการทำข้อตกลงในการพัฒนา (PA)",
          "งานบุคลากร",
          "PA 68 3",
          "https://mgronline.com",
          1
      ],
      [
          "1/2568",
          1,
          "แผนการสอน",
          "งานพัฒนาหลักสูตรการเรียนการสอน",
          "แผนการสอน",
          "https://mgronline.com",
          1
      ]
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: data,
      columns: [
        { data: 0, title: 'Name' },
        { data: 1, title: 'Position' },
        { data: 2, title: 'Office' },
        { data: 3, title: 'Extn.' },
        { data: 4, title: 'Start date' },
        { data: 5, title: 'Salary' },
        { data: 6, title: 'Salary2' },
      ]
    })
  })
</script>