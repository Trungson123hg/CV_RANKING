from fastapi import FastAPI

app = FastAPI()


@app.get("/")
def health_check():
    result = {
        "status": "ok",
        "message": "AI Service is running"
    }
    return result


@app.post("/api/parse-jd")
def parse_jd():
    result = {
        "status": "pending",
        "message": "Endpoint parse-jd is ready for Week 3"
    }
    return result


@app.post("/api/analyze-cv")
def analyze_cv():
    result = {
        "status": "pending",
        "message": "Endpoint analyze-cv is ready for Week 3"
    }
    return result
