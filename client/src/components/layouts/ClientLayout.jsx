import { Outlet, Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { LogOut, BookOpen, UserCircle } from 'lucide-react';
import PasswordNotification from '../PasswordNotification';

const StudentLayout = () => {
  const { logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = () => {
    logout();
    navigate('/');
  };

  return (
    <>
      <PasswordNotification />
      <header className="navbar">
        <Link to="/client/services" className="nav-brand">
          <BookOpen className="highlight" />
          <span>Escuela<span className="highlight">School</span></span>
        </Link>
        <div className="nav-links">
          <Link to="/client/services" className="btn btn-outline" style={{ border: 'none' }}>     
            Explorar CatÃ¡logo
          </Link>
          <Link to="/client/my-services" className="btn btn-outline" style={{ border: 'none' }}>  
            Mis Cursos
          </Link>
          <Link to="/client/profile" className="btn btn-outline" style={{ border: 'none', display: 'flex', alignItems: 'center', gap: '0.4rem' }}>
            <UserCircle size={18} /> Mi Perfil
          </Link>
          <button onClick={handleLogout} className="btn btn-outline" style={{ padding: '0.4rem 1rem' }}>
            <LogOut size={16} /> Salir
          </button>
        </div>
      </header>
      <main className="main-content fade-in">
        <Outlet />
      </main>
    </>
  );
};

export default StudentLayout;
