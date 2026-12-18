import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import DashboardIndex from './components/DashboardIndex';
import EmployersTable from './components/EmployersTable';
import { RequireAnyPermission, RequireAuth, RequirePermission, RequireSuperAdmin } from './components/Guards';
import HomeIndex from './components/HomeIndex';
import LinksTable from './components/LinksTable';
import MyPayslipsPage from './components/MyPayslipsPage';
import NewsArchive from './components/NewsArchive';
import NewsDetail from './components/NewsDetail';
import NewsFormPage from './components/NewsFormPage';
import NewsTable from './components/NewsTable';
import PayslipUploadPage from './components/PayslipUploadPage';
import PayslipsTable from './components/PayslipsTable';
import ProjectAddendaPage from './components/ProjectAddendaPage';
import ProjectFormPage from './components/ProjectFormPage';
import ProjectStatementDetailPage from './components/ProjectStatementDetailPage';
import ProjectStatementFormPage from './components/ProjectStatementFormPage';
import ProjectsTable from './components/ProjectsTable';
import ProjectStatementsPage from './components/ProjectStatementsPage';
import RolesTable from './components/RolesTable';
import SlidesTable from './components/SlidesTable';
import VisitsTable from './components/VisitsTable';
import UsersExcel from './components/UsersExcel';

/**
 * Client-side routes for the dashboard shell. `HomeIndex` renders the app bar
 * and drawer, while each child route fills the main content area.
 */
export default function AppRoutes() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<HomeIndex />}>
                    <Route index element={<DashboardIndex />} />
                    <Route
                        path="visits"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="VisitIndex">
                                    <VisitsTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="slides"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Slide">
                                    <SlidesTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="links"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Link">
                                    <LinksTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="news"
                        element={<NewsArchive />}
                    />
                    <Route
                        path="news/manage"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="News">
                                    <NewsTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="news/manage/create"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="News">
                                    <NewsFormPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="news/manage/:id/edit"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="News">
                                    <NewsFormPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="news/:id"
                        element={<NewsDetail />}
                    />
                    <Route
                        path="employers"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Employer">
                                    <EmployersTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Project">
                                    <ProjectsTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/create"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Project">
                                    <ProjectFormPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/:id/edit"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Project">
                                    <ProjectFormPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/:id/addenda"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Project">
                                    <ProjectAddendaPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/:id/statements"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Statement">
                                    <ProjectStatementsPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/:id/statements/create"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Statement">
                                    <ProjectStatementFormPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/:id/statements/:statementId"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Statement">
                                    <ProjectStatementDetailPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="projects/:id/statements/:statementId/edit"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Statement">
                                    <ProjectStatementFormPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="users"
                        element={
                            <RequireAuth>
                                <RequireAnyPermission permissions={['UserManager', 'UserIndex']}>
                                    <UsersExcel />
                                </RequireAnyPermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="roles"
                        element={
                            <RequireAuth>
                                <RequireSuperAdmin>
                                    <RolesTable />
                                </RequireSuperAdmin>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="payslips"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Payslip">
                                    <PayslipsTable />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="payslips/:id"
                        element={
                            <RequireAuth>
                                <RequirePermission permission="Payslip">
                                    <PayslipUploadPage />
                                </RequirePermission>
                            </RequireAuth>
                        }
                    />
                    <Route
                        path="payslips/mine"
                        element={
                            <RequireAuth>
                                <MyPayslipsPage />
                            </RequireAuth>
                        }
                    />
                    <Route path="*" element={<Navigate to="/" replace />} />
                </Route>
            </Routes>
        </BrowserRouter>
    );
}
