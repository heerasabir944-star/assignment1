
function validateStudentForm() {
    let name = document.forms["studentForm"]["name"].value;
    let age = document.forms["studentForm"]["age"].value;
    let grade = document.forms["studentForm"]["grade"].value;

    if (name === "" || age === "" || grade === "") {
        alert("All fields must be filled!");
        return false;
    }
    if (age <= 0) {
        alert("Age must be a positive number!");
        return false;
    }
    return true;
}

// Confirm delete
function confirmDelete() {
    return confirm("Are you sure you want to delete this student?");
}