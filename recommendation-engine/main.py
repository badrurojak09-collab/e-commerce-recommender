"""FastAPI recommendation engine — Item-Based Collaborative Filtering.

Dijalankan bersama web Laravel dalam satu container, pada loopback saja
(port 8002) sehingga hanya web yang diekspos ke luar:
    uvicorn main:app --host 127.0.0.1 --port 8002
"""

from fastapi import FastAPI, HTTPException, Request
from fastapi.responses import JSONResponse

from app.api.routes import health, model, recommendation

app = FastAPI(
    title="Toko Sinar Jaya — Recommendation Engine",
    description="Item-Based Collaborative Filtering dengan Adjusted Cosine Similarity dan Weighted Sum.",
    version="1.0.0",
)

app.include_router(health.router)
app.include_router(recommendation.router)
app.include_router(model.router)


@app.exception_handler(HTTPException)
async def http_exception_handler(request: Request, exc: HTTPException):
    """Format error konsisten: {"success": false, "error": {"code", "message"}}"""
    detail = exc.detail
    if isinstance(detail, dict) and "code" in detail and "message" in detail:
        error = detail
    else:
        error = {
            "code": f"HTTP_{exc.status_code}",
            "message": str(detail),
        }
    return JSONResponse(status_code=exc.status_code, content={"success": False, "error": error})


@app.get("/api/v1/ping")
async def ping():
    return {"status": "ok"}
