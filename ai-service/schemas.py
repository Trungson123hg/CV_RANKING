from typing import List, Optional

from pydantic import BaseModel, Field


class EducationItem(BaseModel):
    school: str = ""
    degree: str = ""
    major: str = ""
    period: str = ""


class ProjectItem(BaseModel):
    name: str = ""
    description: str = ""
    technologies: List[str] = Field(default_factory=list)


class ParsedCvSchema(BaseModel):
    full_name: str = ""
    email: Optional[str] = None
    phone: Optional[str] = None
    cv_language: str = "unknown"
    years_of_experience: float = 0.0
    skills: List[str] = Field(default_factory=list)
    education: List[EducationItem] = Field(default_factory=list)
    projects: List[ProjectItem] = Field(default_factory=list)
    ai_summary: str = ""


class ParsedJdSchema(BaseModel):
    jd_language: str = "vi"
    min_years: float = 0.0
    required_skills: List[str] = Field(default_factory=list)
    nice_to_have_skills: List[str] = Field(default_factory=list)
    summary: str = ""
