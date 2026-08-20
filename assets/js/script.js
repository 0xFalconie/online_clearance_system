document.addEventListener("DOMContentLoaded", function () {
    const facultySelect = document.getElementById("faculty_id");
    const departmentSelect = document.getElementById("department_id");
    const programmeSelect = document.getElementById("programme_id");
    const graduatingLevelInput = document.getElementById("graduating_level");

    if (facultySelect) {
        facultySelect.addEventListener("change", function () {
            const facultyId = this.value;

            departmentSelect.innerHTML = '<option value="">Loading departments...</option>';
            programmeSelect.innerHTML = '<option value="">Select Programme</option>';
            graduatingLevelInput.value = "";

            if (facultyId === "") {
                departmentSelect.innerHTML = '<option value="">Select Department</option>';
                return;
            }

            const xhr = new XMLHttpRequest();
            xhr.open("POST", "/online_clearance_system/ajax/get_departments.php", true);
            xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

            xhr.onload = function () {
                if (this.status === 200) {
                    departmentSelect.innerHTML = this.responseText;
                } else {
                    departmentSelect.innerHTML = '<option value="">Unable to load departments</option>';
                }
            };

            xhr.send("faculty_id=" + encodeURIComponent(facultyId));
        });
    }

    if (departmentSelect) {
        departmentSelect.addEventListener("change", function () {
            const departmentId = this.value;

            programmeSelect.innerHTML = '<option value="">Loading programmes...</option>';
            graduatingLevelInput.value = "";

            if (departmentId === "") {
                programmeSelect.innerHTML = '<option value="">Select Programme</option>';
                return;
            }

            const xhr = new XMLHttpRequest();
            xhr.open("POST", "/online_clearance_system/ajax/get_programmes.php", true);
            xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

            xhr.onload = function () {
                if (this.status === 200) {
                    programmeSelect.innerHTML = this.responseText;
                } else {
                    programmeSelect.innerHTML = '<option value="">Unable to load programmes</option>';
                }
            };

            xhr.send("department_id=" + encodeURIComponent(departmentId));
        });
    }

    if (programmeSelect) {
        programmeSelect.addEventListener("change", function () {
            const selectedOption = this.options[this.selectedIndex];
            const level = selectedOption.getAttribute("data-level") || "";
            graduatingLevelInput.value = level;
        });
    }
});