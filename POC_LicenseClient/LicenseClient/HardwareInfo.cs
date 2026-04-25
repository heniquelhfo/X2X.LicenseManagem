using System;
using System.Linq;
using System.Management;
using System.Security.Cryptography;
using System.Text;

namespace POC_LicenseClient
{
    /// <summary>
    /// Gera identificador de hardware resiliente à clonagem: HostName_Hash.
    /// Hash = SHA256(ProcessorId + MotherboardSerial + DiskDriveSerial).
    /// Evita MAC Address (facilmente emulável). Componentes via System.Management (WMI).
    /// </summary>
    public static class HardwareInfo
    {
        /// <summary>
        /// Retorna o Hardware ID no formato "HostName_Hash" (hash em hex minúsculo).
        /// </summary>
        public static string GetHardwareId()
        {
            string hostName = SanitizeHostName(Environment.MachineName);
            string hash = GetFingerprint();
            if (string.IsNullOrEmpty(hash))
                return hostName + "_FALLBACK";
            return hostName + "_" + hash;
        }

        /// <summary>
        /// Fingerprint SHA256 dos componentes: Processador, Placa-mãe, Disco (sem MAC).
        /// </summary>
        public static string GetFingerprint()
        {
            string rawData = GetProcessorId() + GetMotherboardSerial() + GetDiskDriveSerial();
            if (string.IsNullOrWhiteSpace(rawData) || rawData.Contains("UNKNOWN") && rawData.Replace("UNKNOWN", "").Replace("-", "").Length == 0)
                return string.Empty;

            using (var sha256 = SHA256.Create())
            {
                byte[] bytes = sha256.ComputeHash(Encoding.UTF8.GetBytes(rawData));
                return BitConverter.ToString(bytes).Replace("-", "").ToLowerInvariant();
            }
        }

        private static string GetProcessorId()
        {
            try
            {
                using (var searcher = new ManagementObjectSearcher("Select ProcessorId From Win32_Processor"))
                {
                    foreach (var mo in searcher.Get().OfType<ManagementObject>())
                    {
                        var id = mo["ProcessorId"]?.ToString();
                        if (!string.IsNullOrWhiteSpace(id)) return id;
                    }
                }
            }
            catch (ManagementException) { }
            return "CPU-UNKNOWN";
        }

        private static string GetMotherboardSerial()
        {
            try
            {
                using (var searcher = new ManagementObjectSearcher("Select SerialNumber From Win32_BaseBoard"))
                {
                    foreach (var mo in searcher.Get().OfType<ManagementObject>())
                    {
                        var sn = mo["SerialNumber"]?.ToString();
                        if (!string.IsNullOrWhiteSpace(sn)) return sn.Trim();
                    }
                }
            }
            catch (ManagementException) { }
            return "MB-UNKNOWN";
        }

        private static string GetDiskDriveSerial()
        {
            try
            {
                using (var searcher = new ManagementObjectSearcher("SELECT SerialNumber FROM Win32_PhysicalMedia"))
                {
                    foreach (var mo in searcher.Get().OfType<ManagementObject>())
                    {
                        var sn = mo["SerialNumber"]?.ToString()?.Trim();
                        if (!string.IsNullOrWhiteSpace(sn)) return sn;
                    }
                }
            }
            catch (ManagementException) { }
            return "DISK-UNKNOWN";
        }

        /// <summary>
        /// Sanitiza o nome do host para uso no ID (sem espaços/caracteres problemáticos).
        /// </summary>
        private static string SanitizeHostName(string name)
        {
            if (string.IsNullOrWhiteSpace(name)) return "HOST";
            var sb = new StringBuilder();
            foreach (char c in name)
            {
                if (char.IsLetterOrDigit(c) || c == '-' || c == '_')
                    sb.Append(c);
                else if (char.IsWhiteSpace(c) || c == '.')
                    sb.Append('_');
            }
            return sb.Length > 0 ? sb.ToString().ToUpperInvariant() : "HOST";
        }
    }
}
