import React, { useState, useEffect } from 'react';
import { Container, Navbar, Nav, Button } from 'react-bootstrap';
import { BrowserRouter as Router, Routes, Route, Navigate, Link } from 'react-router-dom';
import Login from './Login';
import Dashboard from './pages/Dashboard';
import Evaluations from './pages/Evaluations';
import Statistics from './pages/Statistics';
import AuthService from './services/auth.service';
import './App.css';

function App() {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const initAuth = async () => {
      try {
        const token = localStorage.getItem('token');
        if (token) {
          const userData = await AuthService.getCurrentUser();
          setUser(userData);
        }
      } catch (error) {
        console.error('Erreur d\'authentification:', error);
        localStorage.removeItem('token');
      } finally {
        setLoading(false);
      }
    };

    initAuth();
  }, []);

  const handleLogin = (userData) => {
    setUser(userData);
    if (userData.token) {
      localStorage.setItem('token', userData.token);
    }
  };

  const handleLogout = async () => {
    try {
      await AuthService.logout();
    } catch (error) {
      console.error('Erreur lors de la déconnexion:', error);
    } finally {
      setUser(null);
      localStorage.removeItem('token');
    }
  };

  if (loading) {
    return (
      <div className="d-flex justify-content-center align-items-center vh-100">
        <div className="spinner-border" role="status">
          <span className="visually-hidden">Chargement...</span>
        </div>
      </div>
    );
  }

  if (!user) {
    return <Login onLogin={handleLogin} />;
  }

  return (
    <Router>
      <div>
        <Navbar bg="primary" variant="dark" expand="lg">
          <Container>
            <Navbar.Brand as={Link} to="/">ESI Évaluations</Navbar.Brand>
            <Navbar.Toggle aria-controls="basic-navbar-nav" />
            <Navbar.Collapse id="basic-navbar-nav">
              <Nav className="me-auto">
                <Nav.Link as={Link} to="/dashboard">Tableau de bord</Nav.Link>
                <Nav.Link as={Link} to="/evaluations">Évaluations</Nav.Link>
                {(user.role === 'enseignant' || user.role === 'chef_departement' || user.role === 'admin') && (
                  <Nav.Link as={Link} to="/statistics">Statistiques</Nav.Link>
                )}
              </Nav>
              <Nav>
                <span className="navbar-text me-3">
                  Bienvenue, {user.prenom} {user.nom}
                </span>
                <Button variant="outline-light" onClick={handleLogout}>
                  Déconnexion
                </Button>
              </Nav>
            </Navbar.Collapse>
          </Container>
        </Navbar>

        <Container className="mt-4">
          <Routes>
            <Route path="/" element={<Navigate to="/dashboard" />} />
            <Route path="/dashboard" element={<Dashboard />} />
            <Route path="/evaluations" element={<Evaluations />} />
            <Route 
              path="/statistics" 
              element={
                (user.role === 'enseignant' || user.role === 'chef_departement' || user.role === 'admin') 
                  ? <Statistics /> 
                  : <Navigate to="/dashboard" />
              } 
            />
          </Routes>
        </Container>
      </div>
    </Router>
  );
}

export default App;
