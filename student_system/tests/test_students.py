def test_list_students(client):
    response = client.get("/students")
    assert response.status_code == 200
    data = response.json()
    assert len(data) == 3
    assert data[0]["name"] == "Juan Dela Cruz"


def test_search_students(client):
    response = client.get("/students", params={"search": "Maria"})
    assert response.status_code == 200
    assert [s["name"] for s in response.json()] == ["Maria Santos"]


def test_get_student_success(client):
    response = client.get("/students/1")
    assert response.status_code == 200
    assert response.json()["course"] == "BSIT"


def test_get_student_not_found(client):
    response = client.get("/students/999")
    assert response.status_code == 404
    assert response.json()["detail"] == "Student not found"


def test_get_student_invalid_id(client):
    # A string passed to an integer path parameter fails validation
    assert client.get("/students/abc").status_code == 422


def test_create_student(client):
    payload = {"name": "Ana Lopez", "course": "BSIT", "year_level": 1}
    response = client.post("/students", json=payload)
    assert response.status_code == 201
    created = response.json()
    assert created["id"] == 4
    assert created["name"] == "Ana Lopez"
    # The student can now be read back
    assert client.get("/students/4").status_code == 200


def test_create_student_missing_field(client):
    response = client.post("/students", json={"name": "No Course"})
    assert response.status_code == 422


def test_create_student_invalid_year(client):
    payload = {"name": "Ana Lopez", "course": "BSIT", "year_level": 9}
    assert client.post("/students", json=payload).status_code == 422


def test_update_student(client):
    payload = {"name": "Juan D. Cruz", "course": "BSCS", "year_level": 4}
    response = client.put("/students/1", json=payload)
    assert response.status_code == 200
    assert response.json()["course"] == "BSCS"
    assert response.json()["year_level"] == 4


def test_update_student_not_found(client):
    payload = {"name": "Ghost", "course": "BSIT", "year_level": 1}
    assert client.put("/students/999", json=payload).status_code == 404


def test_patch_student_partial(client):
    response = client.patch("/students/2", json={"year_level": 3})
    assert response.status_code == 200
    data = response.json()
    assert data["year_level"] == 3
    assert data["name"] == "Maria Santos"  # unchanged
    assert data["course"] == "BSIT"  # unchanged


def test_delete_student(client):
    response = client.delete("/students/3")
    assert response.status_code == 204
    assert response.text == ""  # 204 has no body
    assert client.get("/students/3").status_code == 404


def test_delete_student_not_found(client):
    assert client.delete("/students/999").status_code == 404
